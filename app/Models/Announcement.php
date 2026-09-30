<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A bulletin board post. Its admin screens and public pages arrive in
 * redesign step 7; the table exists now so the schema is complete.
 */
class Announcement extends Model
{
    public const CATEGORIES = ['Advisory', 'Schedule', 'Fare Update', 'Holiday', 'Route Change'];

    protected $fillable = [
        'title',
        'title_fil',
        'body',
        'body_fil',
        'category',
        'is_pinned',
        'published_at',
        'expires_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
