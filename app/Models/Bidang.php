<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bidang extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * Get the users for the bidang.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get the documents for the bidang.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }
}
