<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Library;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use RefreshDatabase;

    private function createBook(int $index = 1): Book
    {
        return Book::create([
            'title' => "Book Title {$index}",
            'author' => "Author {$index}",
            'publish_year' => 2020 + ($index % 5),
        ]);
    }

    public function test_unauthenticated_requests_are_rejected_with_401(): void
    {
        $library = Library::create(['name' => 'Public Test Library']);
        $book = $this->createBook();

        $this->getJson('/api/libraries')->assertUnauthorized();
        $this->postJson('/api/libraries', ['name' => 'New Library'])->assertUnauthorized();
        $this->getJson("/api/libraries/{$library->id}")->assertUnauthorized();
        $this->putJson("/api/libraries/{$library->id}", ['name' => 'Updated'])->assertUnauthorized();
        $this->deleteJson("/api/libraries/{$library->id}")->assertUnauthorized();
        $this->postJson("/api/libraries/{$library->id}/books", ['book_id' => $book->id])->assertUnauthorized();
        $this->deleteJson("/api/libraries/{$library->id}/books/{$book->id}")->assertUnauthorized();
    }

    public function test_authenticated_user_can_crud_libraries(): void
    {
        Sanctum::actingAs(User::factory()->create());

        // Create
        $createResponse = $this->postJson('/api/libraries', [
            'name' => 'Bacaan Favorit',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'name', 'created_at', 'updated_at'],
            ])
            ->assertJsonPath('data.name', 'Bacaan Favorit');

        $libraryId = $createResponse->json('data.id');
        $this->assertDatabaseHas('libraries', [
            'id' => $libraryId,
            'name' => 'Bacaan Favorit',
        ]);

        // Index (paginated)
        $indexResponse = $this->getJson('/api/libraries');
        $indexResponse
            ->assertOk()
            ->assertJsonStructure([
                'current_page',
                'data' => [
                    '*' => ['id', 'name', 'books_count', 'created_at', 'updated_at'],
                ],
                'last_page',
                'per_page',
                'total',
            ])
            ->assertJsonFragment(['name' => 'Bacaan Favorit']);

        // Show
        $showResponse = $this->getJson("/api/libraries/{$libraryId}");
        $showResponse
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['id', 'name', 'books_count', 'books', 'created_at', 'updated_at'],
            ])
            ->assertJsonPath('data.name', 'Bacaan Favorit');

        // Update
        $updateResponse = $this->putJson("/api/libraries/{$libraryId}", [
            'name' => 'Koleksi Pemrograman',
        ]);
        $updateResponse
            ->assertOk()
            ->assertJsonPath('data.name', 'Koleksi Pemrograman');

        $this->assertDatabaseHas('libraries', [
            'id' => $libraryId,
            'name' => 'Koleksi Pemrograman',
        ]);

        // Delete
        $deleteResponse = $this->deleteJson("/api/libraries/{$libraryId}");
        $deleteResponse->assertOk();

        $this->assertDatabaseMissing('libraries', ['id' => $libraryId]);
    }

    public function test_library_name_must_be_required_and_unique(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Library::create(['name' => 'Existing Library']);

        // Empty name on store
        $this->postJson('/api/libraries', ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        // Duplicate name on store
        $this->postJson('/api/libraries', ['name' => 'Existing Library'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $otherLibrary = Library::create(['name' => 'Other Library']);

        // Empty name on update
        $this->putJson("/api/libraries/{$otherLibrary->id}", ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        // Duplicate name on update
        $this->putJson("/api/libraries/{$otherLibrary->id}", ['name' => 'Existing Library'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_user_can_attach_and_detach_books_and_deleting_library_keeps_books(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $library = Library::create(['name' => 'Tech Reads']);
        $book = $this->createBook(1);

        // Attach book
        $attachResponse = $this->postJson("/api/libraries/{$library->id}/books", [
            'book_id' => $book->id,
        ]);

        $attachResponse
            ->assertCreated()
            ->assertJsonPath('data.id', $library->id)
            ->assertJsonPath('data.books_count', 1)
            ->assertJsonFragment(['id' => $book->id, 'title' => $book->title]);

        $this->assertDatabaseHas('library_books', [
            'library_id' => $library->id,
            'book_id' => $book->id,
        ]);

        // Duplicate book in the same library is rejected with 422
        $this->postJson("/api/libraries/{$library->id}/books", [
            'book_id' => $book->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['book_id']);

        // Non-existent book_id is rejected with 422
        $this->postJson("/api/libraries/{$library->id}/books", [
            'book_id' => 999999,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['book_id']);

        // Detach book
        $this->deleteJson("/api/libraries/{$library->id}/books/{$book->id}")
            ->assertOk();

        $this->assertDatabaseMissing('library_books', [
            'library_id' => $library->id,
            'book_id' => $book->id,
        ]);
        $this->assertDatabaseHas('books', ['id' => $book->id]);

        // Re-attach and delete library: pivot rows deleted, book remains
        $this->postJson("/api/libraries/{$library->id}/books", [
            'book_id' => $book->id,
        ])->assertCreated();

        $this->deleteJson("/api/libraries/{$library->id}")->assertOk();

        $this->assertDatabaseMissing('libraries', ['id' => $library->id]);
        $this->assertDatabaseMissing('library_books', ['library_id' => $library->id]);
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_library_cannot_have_more_than_10_books(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $library = Library::create(['name' => 'Max Capacity Library']);

        for ($i = 1; $i <= 10; $i++) {
            $book = $this->createBook($i);
            $this->postJson("/api/libraries/{$library->id}/books", [
                'book_id' => $book->id,
            ])->assertCreated();
        }

        $this->assertDatabaseCount('library_books', 10);

        $eleventhBook = $this->createBook(11);

        $this->postJson("/api/libraries/{$library->id}/books", [
            'book_id' => $eleventhBook->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['book_id']);

        $this->assertDatabaseCount('library_books', 10);
    }
}
