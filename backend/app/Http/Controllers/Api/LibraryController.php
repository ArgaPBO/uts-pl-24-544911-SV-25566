<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Library;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LibraryController extends Controller
{
    public function index(): JsonResponse
    {
        Log::info('Libraries listed', ['actor_id' => auth()->id()]);

        return response()->json(
            Library::query()
                ->withCount('books')
                ->latest('id')
                ->paginate(10)
        );
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255', 'unique:libraries,name'],
            ]);
        } catch (ValidationException $e) {
            Log::warning('Library validation failed', [
                'actor_id' => auth()->id(),
                'errors' => $e->errors(),
                'request_data' => $request->all(),
            ]);

            throw $e;
        }

        try {
            $library = Library::create($validated);
        } catch (QueryException $e) {
            Log::error('Library creation query failed', [
                'actor_id' => auth()->id(),
                'exception' => $e,
            ]);

            throw $e;
        }

        Log::info('Library created', [
            'actor_id' => auth()->id(),
            'library_id' => $library->id,
        ]);

        return response()->json([
            'message' => 'Library created successfully.',
            'data' => $library->loadCount('books'),
        ], 201);
    }

    public function show(Library $library): JsonResponse
    {
        Log::info('Library viewed', [
            'actor_id' => auth()->id(),
            'library_id' => $library->id,
        ]);

        $library->loadCount('books')->load('books');

        return response()->json([
            'data' => $library,
        ]);
    }

    public function update(Request $request, Library $library): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('libraries', 'name')->ignore($library->id),
                ],
            ]);
        } catch (ValidationException $e) {
            Log::warning('Library validation failed', [
                'actor_id' => auth()->id(),
                'library_id' => $library->id,
                'errors' => $e->errors(),
                'request_data' => $request->all(),
            ]);

            throw $e;
        }

        try {
            $library->update($validated);
        } catch (QueryException $e) {
            Log::error('Library update query failed', [
                'actor_id' => auth()->id(),
                'library_id' => $library->id,
                'exception' => $e,
            ]);

            throw $e;
        }

        Log::info('Library updated', [
            'actor_id' => auth()->id(),
            'library_id' => $library->id,
        ]);

        return response()->json([
            'message' => 'Library updated successfully.',
            'data' => $library->fresh()->loadCount('books'),
        ]);
    }

    public function destroy(Library $library): JsonResponse
    {
        try {
            $library->delete();
        } catch (QueryException $e) {
            Log::error('Library deletion query failed', [
                'actor_id' => auth()->id(),
                'library_id' => $library->id,
                'exception' => $e,
            ]);

            throw $e;
        }

        Log::info('Library deleted', [
            'actor_id' => auth()->id(),
            'library_id' => $library->id,
        ]);

        return response()->json([
            'message' => 'Library deleted successfully.',
        ]);
    }

    public function attachBook(Request $request, Library $library): JsonResponse
    {
        try {
            $validated = $request->validate([
                'book_id' => ['required', 'integer', 'exists:books,id'],
            ]);
        } catch (ValidationException $e) {
            Log::warning('Library book attachment validation failed', [
                'actor_id' => auth()->id(),
                'library_id' => $library->id,
                'errors' => $e->errors(),
                'request_data' => $request->all(),
            ]);

            throw $e;
        }

        $alreadyExists = $library->books()
            ->where('books.id', $validated['book_id'])
            ->exists();

        if ($alreadyExists) {
            Log::warning('Duplicate book attachment rejected', [
                'actor_id' => auth()->id(),
                'library_id' => $library->id,
                'book_id' => $validated['book_id'],
            ]);

            throw ValidationException::withMessages([
                'book_id' => ['The book is already in this library.'],
            ]);
        }

        try {
            $library->books()->attach($validated['book_id']);
        } catch (QueryException $e) {
            Log::error('Library book attachment query failed', [
                'actor_id' => auth()->id(),
                'library_id' => $library->id,
                'book_id' => $validated['book_id'],
                'exception' => $e,
            ]);

            throw $e;
        }

        Log::info('Book added to library', [
            'actor_id' => auth()->id(),
            'library_id' => $library->id,
            'book_id' => $validated['book_id'],
        ]);

        $library->loadCount('books')->load('books');

        return response()->json([
            'message' => 'Book added to library successfully.',
            'data' => $library,
        ], 201);
    }

    public function detachBook(Library $library, Book $book): JsonResponse
    {
        $detached = $library->books()->detach($book->id);

        if ($detached === 0) {
            return response()->json([
                'message' => 'Book not found in this library.',
            ], 404);
        }

        Log::info('Book removed from library', [
            'actor_id' => auth()->id(),
            'library_id' => $library->id,
            'book_id' => $book->id,
        ]);

        return response()->json([
            'message' => 'Book removed from library successfully.',
        ]);
    }
}
