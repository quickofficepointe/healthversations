<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Price, duration and wording for each consultation type.
 * Editable by the admin under Consultation Fees.
 */
class ConsultationFee extends Model
{
    protected $fillable = [
        'type',
        'label',
        'description',
        'duration_minutes',
        'price_kes',
        'price_usd',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'duration_minutes' => 'integer',
        'price_kes' => 'float',
        'price_usd' => 'float',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Starting values, also used if the table is missing or a row was deleted.
     */
    public const DEFAULTS = [
        Consultation::TYPE_INITIAL => [
            'label' => 'Online Initial Consultation',
            'description' => 'Comprehensive health assessment including medical history, lifestyle review, and personalized recommendations via video call.',
            'duration_minutes' => 60,
            'price_kes' => 5000,
            'price_usd' => 31,
            'sort_order' => 1,
        ],
        Consultation::TYPE_FOLLOWUP => [
            'label' => 'Online Follow-up Session',
            'description' => 'Progress review call to track improvements and adjust your wellness plan via video call.',
            'duration_minutes' => 45,
            'price_kes' => 5000,
            'price_usd' => 31,
            'sort_order' => 2,
        ],
        Consultation::TYPE_NUTRITION_REVIEW => [
            'label' => 'Online Nutrition Plan Review',
            'description' => 'Review call with in-depth nutrition analysis and customized meal planning guidance via video call.',
            'duration_minutes' => 45,
            'price_kes' => 5000,
            'price_usd' => 31,
            'sort_order' => 3,
        ],
        Consultation::TYPE_SPECIALIZED => [
            'label' => 'Online Specialized Consultation',
            'description' => 'Focused consultation for specific health conditions including gut health, weight loss, or metabolic issues via video call.',
            'duration_minutes' => 60,
            'price_kes' => 5000,
            'price_usd' => 31,
            'sort_order' => 4,
        ],
        Consultation::TYPE_PHYSICAL => [
            'label' => 'Physical Consultation (2 hours)',
            'description' => 'In-person consultation at our Nairobi office (Trio complex behind garden city off Thika road). Comprehensive health assessment, physical examination, and personalized recommendations in a 2-hour dedicated session with our expert.',
            'duration_minutes' => 120,
            'price_kes' => 10000,
            'price_usd' => null,
            'sort_order' => 5,
        ],
    ];

    protected static ?Collection $keyed = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::$keyed = null);
        static::deleted(fn () => static::$keyed = null);
    }

    /**
     * Every consultation type, keyed by type, in display order.
     */
    public static function allKeyed(): Collection
    {
        if (static::$keyed === null) {
            try {
                $rows = static::orderBy('sort_order')->get()->keyBy('type');
            } catch (\Illuminate\Database\QueryException $e) {
                $rows = collect();
            }

            foreach (self::DEFAULTS as $type => $defaults) {
                if (!$rows->has($type)) {
                    $rows->put($type, new static(['type' => $type, 'is_active' => true] + $defaults));
                }
            }

            static::$keyed = $rows->sortBy('sort_order');
        }

        return static::$keyed;
    }

    public static function forType(?string $type): self
    {
        return static::allKeyed()->get($type)
            ?? static::allKeyed()->get(Consultation::TYPE_INITIAL);
    }

    public static function active(): Collection
    {
        return static::allKeyed()->filter(fn ($fee) => $fee->is_active);
    }

    public function isPhysical(): bool
    {
        return $this->type === Consultation::TYPE_PHYSICAL;
    }

    /**
     * "45 min", "1 hour", "2 hours", "1 hr 30 min".
     */
    public function getDurationLabelAttribute(): string
    {
        $minutes = (int) $this->duration_minutes;
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if ($hours === 0) {
            return "{$rest} min";
        }
        if ($rest === 0) {
            return $hours === 1 ? '1 hour' : "{$hours} hours";
        }

        return "{$hours} hr {$rest} min";
    }
}
