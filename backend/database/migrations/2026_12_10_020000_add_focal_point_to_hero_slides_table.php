<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hero_slides', function (Blueprint $table) {
            if (! Schema::hasColumn('hero_slides', 'focal_x')) {
                $table->unsignedTinyInteger('focal_x')->default(50)->after('image_path');
            }
            if (! Schema::hasColumn('hero_slides', 'focal_y')) {
                $table->unsignedTinyInteger('focal_y')->default(38)->after('focal_x');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hero_slides', function (Blueprint $table) {
            $cols = array_values(array_filter(['focal_x', 'focal_y'], fn ($c) => Schema::hasColumn('hero_slides', $c)));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
