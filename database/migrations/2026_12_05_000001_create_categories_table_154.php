<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 60)->unique();
                $table->string('code', 50)->nullable();
                $table->text('description')->nullable();
                $table->string('base_unit', 20)->default('kg');
                $table->string('color', 7)->default('#22C55E');
                $table->string('icon', 40)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
            if (!Schema::hasColumn('categories', 'base_unit')) {
                $table->string('base_unit', 20)->default('kg')->after('description');
            }
            if (!Schema::hasColumn('categories', 'color')) {
                $table->string('color', 7)->default('#22C55E')->after('base_unit');
            }
            if (!Schema::hasColumn('categories', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('icon');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table) {
                $kolomTambahan = array_filter(
                    ['description', 'base_unit', 'color'],
                    fn ($kolom) => Schema::hasColumn('categories', $kolom)
                );

                if (!empty($kolomTambahan)) {
                    $table->dropColumn($kolomTambahan);
                }
            });
        }
    }
};