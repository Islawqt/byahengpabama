<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One post in one more language (fil = Tagalog, ceb = Bisaya).
 */
class AnnouncementTranslation extends Model
{
    public const LOCALES = ['fil', 'ceb'];

    protected $fillable = ['announcement_id', 'locale', 'title', 'body'];

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }
}
