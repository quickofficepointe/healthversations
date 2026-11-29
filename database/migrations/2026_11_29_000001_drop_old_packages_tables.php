<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The old wellness packages were retired in November 2026 in favour of the
 * coaching programmes (coaching_packages). Their pages redirect to /coaching.
 * A copy of the live table was saved in ~/backups before this ran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('packages');
        Schema::dropIfExists('packagecategories');
    }

    public function down(): void
    {
        // Recreates the empty tables; restore rows from the backup if needed.
        if (!Schema::hasTable('packagecategories')) {
            Schema::create('packagecategories', function (Blueprint $table) {
                $table->id();
                $table->string('category_name')->index();
                $table->string('slug')->unique();
                $table->text('category_description');
                $table->string('category_image')->nullable();
                $table->string('category_tags')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('packages')) {
            Schema::create('packages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id');
                $table->string('package_name')->index();
                $table->string('slug')->unique();
                $table->text('package_description');
                $table->string('package_tags')->nullable();
                $table->string('package_image')->nullable();
                $table->timestamps();
            });
        }
    }
};
