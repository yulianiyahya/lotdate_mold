<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Part name boleh kembar; yang tidak boleh kembar hanya part no
 * (dicek lewat kode, bukan index database).
 *
 * Migration ini menghapus index UNIQUE pada kolom part_name bila ada.
 * Kalau tidak ada, tidak terjadi apa-apa.
 */
return new class extends Migration
{
    public function up(): void
    {
        $names = collect(DB::select(
            "SHOW INDEX FROM molds WHERE Column_name = 'part_name' AND Non_unique = 0"
        ))->pluck('Key_name')->unique();

        foreach ($names as $name) {
            if ($name !== 'PRIMARY') {
                DB::statement("ALTER TABLE molds DROP INDEX `{$name}`");
            }
        }
    }

    public function down(): void
    {
        // sengaja kosong
    }
};