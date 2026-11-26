<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Beatrice's coaching packages (November 2026 posters).
     */
    private const PACKAGES = [
        [
            'package_name' => 'Kickstart',
            'duration' => '1 Month',
            'duration_note' => '30 days',
            'price_kes' => 100000,
            'description' => 'A focused, personalised programme to jumpstart your fat loss and improve your gut health.',
            'features_heading' => 'Ideal for you if you want to:',
            'badge' => null,
            'features' => [
                'Kickstart healthy, sustainable fat loss',
                'Reduce bloating and digestive discomfort',
                'Build better eating and lifestyle habits',
            ],
        ],
        [
            'package_name' => 'Transform',
            'duration' => '6 Months',
            'duration_note' => '24 weeks',
            'price_kes' => 500000,
            'description' => 'A comprehensive programme to help you lose fat, heal your gut and build lasting, healthy habits.',
            'features_heading' => "What you'll achieve:",
            'badge' => 'Most Popular',
            'features' => [
                'Sustainable, steady fat loss (up to 12 kg, ~2 kg per month)',
                'Better gut health and digestion (less bloating, reflux and discomfort)',
                'Stronger, long-term healthy habits',
            ],
        ],
        [
            'package_name' => 'Thrive',
            'duration' => '12 Months',
            'duration_note' => '52 weeks',
            'price_kes' => 800000,
            'description' => 'A long-term coaching experience for lasting fat loss, optimal gut health and a healthier, more energetic you.',
            'features_heading' => "What you'll achieve:",
            'badge' => null,
            'features' => [
                'Lasting fat loss and healthy weight management (up to 24 kg, ~2 kg per month)',
                'Improved and resilient gut health',
                'A personalised maintenance plan for long-term results',
            ],
        ],
    ];

    public function up(): void
    {
        Schema::table('coaching_packages', function (Blueprint $table) {
            $table->string('subtitle')->default('Programme')->after('package_name');
            $table->string('duration_note')->nullable()->after('duration');
            $table->text('description')->nullable()->after('duration_note');
            $table->string('features_heading')->nullable()->after('description');
            $table->string('badge')->nullable()->after('features_heading');
        });

        $names = array_column(self::PACKAGES, 'package_name');

        // The two old sample packages were never shown on the site; hide them
        // so only the real packages appear in the new homepage section.
        DB::table('coaching_packages')->whereNotIn('package_name', $names)->update(['is_active' => false]);

        $now = now();
        foreach (self::PACKAGES as $i => $package) {
            if (DB::table('coaching_packages')->where('package_name', $package['package_name'])->exists()) {
                continue;
            }

            $features = $package['features'];
            unset($package['features']);

            $id = DB::table('coaching_packages')->insertGetId($package + [
                'subtitle' => 'Programme',
                'price_usd' => 0,
                'bg_color' => '#93C754',
                'button_text' => 'Apply for Coaching',
                'button_link' => null,
                'is_active' => true,
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($features as $order => $feature) {
                DB::table('packagefeatures')->insert([
                    'coachingpackage_id' => $id,
                    'feature' => $feature,
                    'sort_order' => $order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('coaching_packages', function (Blueprint $table) {
            $table->dropColumn(['subtitle', 'duration_note', 'description', 'features_heading', 'badge']);
        });
    }
};
