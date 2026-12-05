<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One product inside a combo pack, with how many of it the pack holds. */
class ComboItem extends Model
{
    protected $guarded = [];

    protected $casts = ['quantity' => 'integer', 'position' => 'integer'];

    public function combo(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'combo_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
