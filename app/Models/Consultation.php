<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Consultation extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'type',
        'consultation_date',
        'consultation_time',
        'location',
        'timezone',
        'health_concerns',
        'notes',
        'fee',
        'usd_equivalent',
        'status',
        'payment_status',
        'payment_reference',
        'payment_method',
        'etims_requested',
        'etims_kra_pin',
        'etims_business_name',
        'etims_invoice_number',
        'etims_invoice_path',
        'etims_invoice_sent_at',
    ];

    protected $casts = [
        'etims_requested' => 'boolean',
        'etims_invoice_sent_at' => 'datetime',
    ];

    // Consultation Types
    const TYPE_INITIAL = 'initial';
    const TYPE_FOLLOWUP = 'followup';
    const TYPE_NUTRITION_REVIEW = 'nutrition_review';
    const TYPE_SPECIALIZED = 'specialized';
    const TYPE_PHYSICAL = 'physical';

    // Status Constants
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // Payment Status Constants
    const PAYMENT_PENDING = 'pending';
    const PAYMENT_UNPAID = 'unpaid';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_FAILED = 'failed';
    const PAYMENT_REFUNDED = 'refunded';
    const PAYMENT_PROCESSING = 'processing';

    const PAYMENT_STATUSES = [
        self::PAYMENT_PENDING,
        self::PAYMENT_UNPAID,
        self::PAYMENT_PAID,
        self::PAYMENT_FAILED,
        self::PAYMENT_REFUNDED,
        self::PAYMENT_PROCESSING
    ];

    // Location Constants
    const LOCATION_KENYA = 'kenya';
    const LOCATION_INTERNATIONAL = 'international';

    // Fees, durations and labels live in consultation_fees (admin: Consultation Fees).
    // KES charged for international clients = USD price x this rate.
    const USD_TO_KES = 150;

    /**
     * [type => label]. Pass true to list only types open for booking.
     */
    public static function getTypes(bool $activeOnly = false)
    {
        $fees = $activeOnly ? ConsultationFee::active() : ConsultationFee::allKeyed();

        return $fees->mapWithKeys(fn ($fee) => [$fee->type => $fee->label])->all();
    }

    public function feeConfig(): ConsultationFee
    {
        return ConsultationFee::forType($this->type);
    }

    public function getDuration()
    {
        return $this->feeConfig()->duration_label;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * eTIMS requested but no invoice attached yet.
     */
    public function scopeEtimsPending($query)
    {
        return $query->where('etims_requested', true)->whereNull('etims_invoice_path');
    }

    public function hasEtimsInvoice(): bool
    {
        return $this->etims_requested && !empty($this->etims_invoice_path);
    }

    public function calculateFee()
    {
        $config = $this->feeConfig();

        if ($this->type === self::TYPE_PHYSICAL) {
            $this->fee = $config->price_kes;
            $this->usd_equivalent = null;
            $this->location = self::LOCATION_KENYA; // Force local location
        } elseif ($this->location === self::LOCATION_KENYA) {
            $this->fee = $config->price_kes;
            $this->usd_equivalent = null;
        } else {
            $usd = $config->price_usd ?: round($config->price_kes / self::USD_TO_KES, 2);
            $this->fee = $usd * self::USD_TO_KES;
            $this->usd_equivalent = $usd;
        }
    }

    /**
     * What this booking costs, from the fee saved when it was booked,
     * so later price changes don't rewrite past bookings.
     */
    public function getDisplayAmountAttribute()
    {
        if ($this->fee === null) {
            $this->calculateFee();
        }

        if ($this->type !== self::TYPE_PHYSICAL && $this->location === self::LOCATION_INTERNATIONAL && $this->usd_equivalent) {
            return [
                'amount' => (float) $this->usd_equivalent,
                'currency' => 'USD',
                'formatted' => '$' . number_format($this->usd_equivalent, 2),
            ];
        }

        return [
            'amount' => (float) $this->fee,
            'currency' => 'KES',
            'formatted' => 'Ksh ' . number_format($this->fee),
        ];
    }

    public function getTypeLabelAttribute()
    {
        return self::getTypes()[$this->type] ?? 'Unknown Type';
    }

    public function getStatusLabelAttribute()
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_CONFIRMED => 'Confirmed',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CANCELLED => 'Cancelled'
        ][$this->status] ?? 'Unknown Status';
    }

    public function getStatusColorAttribute()
    {
        return [
            self::STATUS_PENDING => 'bg-yellow-100 text-yellow-800',
            self::STATUS_APPROVED => 'bg-green-100 text-green-800',
            self::STATUS_CONFIRMED => 'bg-blue-100 text-blue-800',
            self::STATUS_COMPLETED => 'bg-purple-100 text-purple-800',
            self::STATUS_CANCELLED => 'bg-red-100 text-red-800'
        ][$this->status] ?? 'bg-gray-100 text-gray-800';
    }

    public static function isTimeSlotAvailable($date, $time, $type)
    {
        $duration = ConsultationFee::forType($type)->duration_minutes ?: 60;

        $blockedSlot = BlockedSlot::where('blocked_date', $date)
            ->where(function($query) use ($time, $duration) {
                $startTime = Carbon::parse($time);
                $endTime = (clone $startTime)->addMinutes($duration);

                // Any overlap between the block and the requested slot
                $query->where('start_time', '<', $endTime->format('H:i:s'))
                      ->where('end_time', '>', $startTime->format('H:i:s'));
            })
            ->exists();

        if ($blockedSlot) {
            return false;
        }

        $existingBooking = self::where('consultation_date', $date)
            ->where('consultation_time', $time)
            ->where('type', $type)
            ->whereIn('status', [self::STATUS_PENDING, self::STATUS_APPROVED])
            ->exists();

        return !$existingBooking;
    }

    public static function getAvailableTimeSlots($date)
    {
        $allTimeSlots = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00'];
        $availableSlots = [];

        foreach ($allTimeSlots as $time) {
            $isBlocked = BlockedSlot::where('blocked_date', $date)
                ->where(function($query) use ($time) {
                    $startTime = Carbon::parse($time);
                    $query->where('start_time', '<=', $startTime->format('H:i:s'))
                          ->where('end_time', '>', $startTime->format('H:i:s'));
                })->exists();

            $isBooked = self::where('consultation_date', $date)
                ->where('consultation_time', $time)
                ->whereIn('status', [self::STATUS_PENDING, self::STATUS_APPROVED])
                ->exists();

            if (!$isBlocked && !$isBooked) {
                $availableSlots[] = $time;
            }
        }

        return $availableSlots;
    }

    public static function getAvailablePhysicalTimeSlots($date)
    {
        $allTimeSlots = ['08:00', '10:00', '12:00', '14:00'];
        $availableSlots = [];

        foreach ($allTimeSlots as $time) {
            $startTime = Carbon::parse($time);
            $endTime = (clone $startTime)->addMinutes(120);

            $isBlocked = BlockedSlot::where('blocked_date', $date)
                ->where(function($query) use ($startTime, $endTime) {
                    $query->where('start_time', '<', $endTime->format('H:i:s'))
                          ->where('end_time', '>', $startTime->format('H:i:s'));
                })->exists();

            $isBooked = self::where('consultation_date', $date)
                ->where('type', self::TYPE_PHYSICAL)
                ->where(function($query) use ($startTime, $endTime) {
                    $query->where('consultation_time', '>=', $startTime->format('H:i'))
                          ->where('consultation_time', '<', $endTime->format('H:i'));
                })
                ->whereIn('status', [self::STATUS_PENDING, self::STATUS_APPROVED])
                ->exists();

            if (!$isBlocked && !$isBooked) {
                $availableSlots[] = $time;
            }
        }

        return $availableSlots;
    }
}
