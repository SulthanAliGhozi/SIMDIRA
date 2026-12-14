<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cabinets', function (Blueprint $table) {
            $table->text('philosophy')->nullable()->after('mission');
            $table->string('logo_path')->nullable()->after('philosophy');
        });

        Schema::table('divisions', function (Blueprint $table) {
            $table->string('unit_type', 20)->default('departemen')->after('code'); // pimpinan, biro, departemen
            $table->string('banner_photo')->nullable()->after('description');
            $table->json('work_programs')->nullable()->after('banner_photo');
            $table->unsignedTinyInteger('sort_order')->default(10)->after('work_programs');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar')->nullable()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar');
        });

        Schema::table('divisions', function (Blueprint $table) {
            $table->dropColumn(['unit_type', 'banner_photo', 'work_programs', 'sort_order']);
        });

        Schema::table('cabinets', function (Blueprint $table) {
            $table->dropColumn(['philosophy', 'logo_path']);
        });
    }
};
