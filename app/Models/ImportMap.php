<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ImportMap extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'import_map';

    protected $primaryKey = null;

    protected $fillable = ['source', 'source_id', 'target_id', 'target_type'];

    public function target(): MorphTo
    {
        return $this->morphTo();
    }
}
