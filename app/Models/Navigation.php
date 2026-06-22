<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Navigation extends Model
{
    protected $fillable = ['key', 'label'];

    public function items(): HasMany
    {
        return $this->hasMany(NavItem::class);
    }
}
