<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('molds', function (Blueprint $table) {
            if (! Schema::hasColumn('molds', 'no_mold')) {
                $table->string('no_mold', 100)->nullable()->after('id');
            }
            if (! Schema::hasColumn('molds', 'customer')) {
                $table->string('customer', 150)->nullable()->after('part_no');
            }
            if (! Schema::hasColumn('molds', 'project')) {
                $table->string('project', 150)->nullable()->after('customer');
            }
            if (! Schema::hasColumn('molds', 'name_tag_kmi')) {
                $table->string('name_tag_kmi', 150)->nullable()->after('category');
            }
        });
    }

    public function down(): void
    {
        Schema::table('molds', function (Blueprint $table) {
            foreach (['no_mold', 'customer', 'project', 'name_tag_kmi'] as $col) {
                if (Schema::hasColumn('molds', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};