<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('molds', function (Blueprint $table) {
            // 'aktif' | 'runout'. Mold lama otomatis berstatus aktif.
            $table->string('kondisi', 10)->default('aktif')->after('is_active');
            $table->string('runout_reason', 50)->nullable()->after('kondisi');
            $table->string('runout_note', 255)->nullable()->after('runout_reason');
            $table->timestamp('runout_at')->nullable()->after('runout_note');
            $table->unsignedBigInteger('runout_by')->nullable()->after('runout_at');
        });
    }

    public function down(): void
    {
        Schema::table('molds', function (Blueprint $table) {
            $table->dropColumn(['kondisi', 'runout_reason', 'runout_note', 'runout_at', 'runout_by']);
        });
    }
};