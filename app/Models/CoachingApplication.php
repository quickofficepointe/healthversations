<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Someone who clicked "Apply for Coaching" on a coaching package.
 */
class CoachingApplication extends Model
{
    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'enrolled' => 'Enrolled',
        'declined' => 'Not a fit',
    ];

    public const CONTACT_METHODS = [
        'whatsapp' => 'WhatsApp',
        'call' => 'Phone call',
        'email' => 'Email',
    ];

    protected $fillable = [
        'coaching_package_id',
        'package_name',
        'package_price_kes',
        'name',
        'email',
        'phone',
        'country',
        'goals',
        'preferred_contact',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'package_price_kes' => 'float',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(CoachingPackages::class, 'coaching_package_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusColorAttribute(): string
    {
        return [
            'new' => 'bg-yellow-100 text-yellow-800',
            'contacted' => 'bg-blue-100 text-blue-800',
            'enrolled' => 'bg-green-100 text-green-800',
            'declined' => 'bg-gray-100 text-gray-600',
        ][$this->status] ?? 'bg-gray-100 text-gray-600';
    }
}
