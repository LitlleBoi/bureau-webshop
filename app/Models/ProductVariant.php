<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Eén kleur/maat-combinatie van een product, met eigen voorraad. */
class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'color',
        'size',
        'stock',
    ];

    protected $casts = [
        'stock' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Bijv. "Geel · maat S" of "Zwart". */
    public function label(): string
    {
        return $this->size !== null ? "{$this->color} · maat {$this->size}" : $this->color;
    }
}
