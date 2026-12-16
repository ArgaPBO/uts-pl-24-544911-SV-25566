<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Library extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    /**
     * Books belonging to this library.
     */
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'library_books')->withTimestamps();
    }
}
