<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Kalnoy\Nestedset\NodeTrait;

class NavItem extends Model
{
    use NodeTrait;

    protected $fillable = [
        'navigation_id',
        'label',
        'url',
        'linkable_id',
        'linkable_type',
        'parent_id',
    ];

    public function navigation(): BelongsTo
    {
        return $this->belongsTo(Navigation::class);
    }

    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }
}
