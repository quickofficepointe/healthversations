<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = [
        'category_id',
        'package_name',
        'slug',
        'package_description',
        'package_tags',
        'package_image',
    ];

    /**
     * Get the category that owns the package.
     */
    public function category()
    {
        return $this->belongsTo(PackageCategory::class, 'category_id');
    }

    /**
     * Category name for display, or null if the category is missing.
     */
    public function getCategoryNameAttribute(): ?string
    {
        try {
            return $this->category?->category_name;
        } catch (\Illuminate\Database\QueryException $e) {
            return null;
        }
    }

    /**
     * Plain-text description (the admin editor stores HTML).
     */
    public function getPlainDescriptionAttribute(): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $this->package_description))));
    }
}
