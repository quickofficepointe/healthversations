<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coaching_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coaching_package_id')->nullable()->constrained('coaching_packages')->nullOnDelete();
            $table->string('package_name');
            $table->decimal('package_price_kes', 12, 2)->nullable();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('country', 100)->nullable();
            $table->text('goals');
            $table->string('preferred_contact', 20)->default('whatsapp');
            $table->string('status', 20)->default('new');
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coaching_applications');
    }
};
