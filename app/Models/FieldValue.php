<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FieldValue extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'content_entry_id',
        'field_key',
        'value_string',
        'value_int',
        'value_decimal',
        'value_date',
        'value_json',
    ];

    protected $casts = [
        'value_int' => 'integer',
        'value_decimal' => 'decimal:4',
        'value_date' => 'datetime',
        'value_json' => 'array',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(ContentEntry::class, 'content_entry_id');
    }
}
