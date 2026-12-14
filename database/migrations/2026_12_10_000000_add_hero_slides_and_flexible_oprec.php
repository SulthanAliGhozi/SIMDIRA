<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('subtitle')->nullable();
            $table->string('image_path');
            $table->string('cta_label')->nullable();
            $table->string('cta_url')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('oprec_batches', function (Blueprint $table) {
            $table->string('oprec_type', 30)->default('pengurus')->after('slug');
            $table->foreignId('pic_division_id')->nullable()->after('oprec_type')->constrained('divisions')->nullOnDelete();
            $table->foreignId('pic_user_id')->nullable()->after('pic_division_id')->constrained('users')->nullOnDelete();
            $table->foreignId('event_id')->nullable()->after('pic_user_id')->constrained('events')->nullOnDelete();
            $table->string('audience', 30)->default('semua_mahasiswa')->after('event_id');
            $table->json('committee_divisions')->nullable()->after('audience');
        });

        Schema::table('oprec_applications', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('oprec_batch_id')->constrained('users')->nullOnDelete();
            $table->string('committee_division_choice', 120)->nullable()->after('accepted_division_id');
        });
    }

    public function down(): void
    {
        Schema::table('oprec_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('committee_division_choice');
        });

        Schema::table('oprec_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pic_division_id');
            $table->dropConstrainedForeignId('pic_user_id');
            $table->dropConstrainedForeignId('event_id');
            $table->dropColumn(['oprec_type', 'audience', 'committee_divisions']);
        });

        Schema::dropIfExists('hero_slides');
    }
};
