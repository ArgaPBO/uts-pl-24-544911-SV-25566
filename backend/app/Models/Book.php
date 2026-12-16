<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'author',
        'publish_year',
    ];

    protected function casts(): array
    {
        return [
            'publish_year' => 'integer',
        ];
    }

    /**
     * Libraries that contain this book.
     */
    public function libraries(): BelongsToMany
    {
        return $this->belongsToMany(Library::class, 'library_books')->withTimestamps();
    }
}