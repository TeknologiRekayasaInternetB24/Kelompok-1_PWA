<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_visits', function (Blueprint $table) {
            $table->string('referrer')->nullable()->after('path');
            $table->string('city')->nullable()->after('referrer');
            $table->string('device')->nullable()->after('city');
            $table->string('utm_source')->nullable()->after('device');
        });
    }

    public function down(): void
    {
        Schema::table('site_visits', function (Blueprint $table) {
            $table->dropColumn(['referrer', 'city', 'device', 'utm_source']);
        });
    }
};
