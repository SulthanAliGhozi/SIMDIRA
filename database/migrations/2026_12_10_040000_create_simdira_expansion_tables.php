<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('event_registrations') && ! Schema::hasColumn('event_registrations', 'certificate_code')) {
            Schema::table('event_registrations', function (Blueprint $table) {
                $table->string('certificate_code', 40)->nullable()->unique()->after('attended_at');
            });
        }

        if (! Schema::hasTable('merchandise_products')) {
            Schema::create('merchandise_products', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('category', 60)->default('Merchandise');
                $table->unsignedInteger('price')->default(0);
                $table->unsignedInteger('stock')->default(0);
                $table->json('sizes')->nullable();
                $table->string('image')->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('merchandise_orders')) {
            Schema::create('merchandise_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_code', 40)->unique();
                $table->foreignId('merchandise_product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('buyer_name');
                $table->string('buyer_nim', 30)->nullable();
                $table->string('buyer_email');
                $table->string('buyer_phone', 25);
                $table->string('size', 20)->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->unsignedInteger('total_amount')->default(0);
                $table->string('payment_status', 20)->default('pending'); // pending, awaiting_verification, paid, failed, expired
                $table->string('payment_method', 30)->nullable();
                $table->string('proof_image')->nullable();
                $table->string('midtrans_order_id', 80)->nullable();
                $table->string('midtrans_snap_token', 120)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('order_status', 20)->default('processing'); // processing, ready_pickup, completed, cancelled
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('academic_resources')) {
            Schema::create('academic_resources', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->string('course_name', 120);
                $table->unsignedTinyInteger('semester')->default(1);
                $table->string('category', 50)->default('Modul Praktikum'); // UTS, UAS, Modul Praktikum, Proyek Akhir, Catatan
                $table->string('academic_year', 20)->default('2025/2026');
                $table->text('description')->nullable();
                $table->string('file_path')->nullable();
                $table->string('external_url')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('download_count')->default(0);
                $table->boolean('is_published')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('elections')) {
            Schema::create('elections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cabinet_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->dateTime('start_at');
                $table->dateTime('end_at');
                $table->boolean('is_active')->default(true);
                $table->boolean('show_live_results')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('election_candidates')) {
            Schema::create('election_candidates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('election_id')->constrained()->cascadeOnDelete();
                $table->unsignedTinyInteger('candidate_number')->default(1);
                $table->string('chair_name');
                $table->string('vice_name');
                $table->string('tagline')->nullable();
                $table->string('photo')->nullable();
                $table->text('vision')->nullable();
                $table->text('mission')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('election_votes')) {
            Schema::create('election_votes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('election_id')->constrained()->cascadeOnDelete();
                $table->foreignId('election_candidate_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('voter_nim', 30);
                $table->string('voter_name');
                $table->timestamp('voted_at');
                $table->timestamps();

                $table->unique(['election_id', 'user_id']);
                $table->unique(['election_id', 'voter_nim']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('election_votes');
        Schema::dropIfExists('election_candidates');
        Schema::dropIfExists('elections');
        Schema::dropIfExists('academic_resources');
        Schema::dropIfExists('merchandise_orders');
        Schema::dropIfExists('merchandise_products');
        if (Schema::hasTable('event_registrations') && Schema::hasColumn('event_registrations', 'certificate_code')) {
            Schema::table('event_registrations', function (Blueprint $table) {
                $table->dropUnique(['certificate_code']);
                $table->dropColumn('certificate_code');
            });
        }
        Schema::dropIfExists('notifications');
    }
};
