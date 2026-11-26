<?php

use App\Models\ConsultationFee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_fees', function (Blueprint $table) {
            $table->id();
            $table->string('type')->unique();
            $table->string('label');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->decimal('price_kes', 10, 2);
            $table->decimal('price_usd', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Prices from Beatrice, November 2026: virtual 60 min KSh 5,000,
        // physical 2 hours KSh 10,000, review calls 45 min KSh 5,000.
        $now = now();
        foreach (ConsultationFee::DEFAULTS as $type => $row) {
            DB::table('consultation_fees')->insert(['type' => $type, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now] + $row);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_fees');
    }
};
