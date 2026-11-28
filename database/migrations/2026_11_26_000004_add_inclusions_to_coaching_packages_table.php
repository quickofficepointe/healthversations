<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coaching_packages', function (Blueprint $table) {
            $table->text('inclusions')->nullable()->after('badge');      // one item per line
            $table->string('payment_note')->nullable()->after('inclusions');
        });

        DB::table('coaching_packages')
            ->whereIn('package_name', ['Transform', 'Thrive'])
            ->update(['payment_note' => 'Instalment plans available · M-Pesa or bank transfer']);

        DB::table('coaching_packages')
            ->where('package_name', 'Kickstart')
            ->update(['payment_note' => 'Pay via M-Pesa or bank transfer']);
    }

    public function down(): void
    {
        Schema::table('coaching_packages', function (Blueprint $table) {
            $table->dropColumn(['inclusions', 'payment_note']);
        });
    }
};
