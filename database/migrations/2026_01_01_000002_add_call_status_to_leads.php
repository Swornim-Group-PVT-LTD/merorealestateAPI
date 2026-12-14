<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead01lead_info', function (Blueprint $table) {
            $table->string('lead01call_status', 16)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lead01lead_info', function (Blueprint $table) {
            $table->dropColumn('lead01call_status');
        });
    }
};
