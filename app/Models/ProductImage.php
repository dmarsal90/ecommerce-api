<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ProductImage extends Model
{
    use HasFactory;

    // The resource prints the colour slug for every photo, so load it with them instead of once per photo.
    protected $with = ['colorValue'];

    protected $fillable = [
        'color_value_id',
        'imageable_type',
        'imageable_id',
        'path',
        'alt_text',
        'sort_order',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function colorValue(): BelongsTo
    {
        return $this->belongsTo(ProductAttributeValue::class, 'color_value_id');
    }

    public function imageable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }
}
