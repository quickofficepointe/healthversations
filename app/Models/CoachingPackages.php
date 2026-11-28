<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoachingPackages extends Model
{
    protected $fillable = [
        'package_name',
        'subtitle',
        'duration',
        'duration_note',
        'description',
        'features_heading',
        'badge',
        'inclusions',
        'payment_note',
        'price_usd',
        'price_kes',
        'bg_color',
        'button_text',
        'button_link',
        'is_active',
        'image',
        'sort_order'
    ];

    public function features(): HasMany
    {
        return $this->hasMany(PackageFeatures::class, 'coachingpackage_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * "What's included" items, one per line in the admin form.
     */
    public function getInclusionListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->inclusions))));
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(CoachingApplication::class, 'coaching_package_id');
    }

    // Method to format price based on currency
    public function formattedPrice($currency = 'usd'): string
    {
        if ($currency === 'kes') {
            return 'KSh ' . number_format($this->price_kes, 2);
        }

        return '$' . number_format($this->price_usd, 2);
    }
      public function enrollments()
    {
        return $this->hasMany(CoachingEnrollment::class);
    }
}
