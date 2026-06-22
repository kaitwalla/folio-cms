<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphedByMany;

class Media extends Model
{
    use HasUuids;

    protected $fillable = [
        'uuid',
        'disk',
        'path',
        'mime',
        'size',
        'width',
        'height',
        'alt',
        'focal',
        'variants',
        'uploaded_by',
    ];

    protected $casts = [
        'focal' => 'array',
        'variants' => 'array',
        'size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function entries(): MorphedByMany
    {
        return $this->morphedByMany(ContentEntry::class, 'mediable');
    }
}
