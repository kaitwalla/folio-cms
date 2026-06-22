<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Block extends Model
{
    use HasUuids;

    protected $fillable = ['uuid', 'key', 'label', 'body_blocks'];

    protected $casts = [
        'body_blocks' => 'array',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }
}
