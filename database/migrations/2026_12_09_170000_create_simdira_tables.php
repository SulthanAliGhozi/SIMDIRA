<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cabinets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false);
            $table->text('vision')->nullable();
            $table->text('mission')->nullable();
            $table->timestamps();
        });

        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code', 15)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nim', 30)->nullable()->unique()->after('name');
            $table->string('phone', 25)->nullable()->after('email');
            $table->foreignId('division_id')->nullable()->after('password')->constrained('divisions')->nullOnDelete();
            $table->string('position')->nullable()->after('division_id');
            $table->boolean('is_active')->default(true)->after('position');
        });

        Schema::create('schedule_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('color', 20)->default('#3b82f6');
            $table->boolean('is_full_day_lock')->default(false);
            $table->boolean('is_blackout')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabinet_id')->constrained('cabinets')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->foreignId('schedule_tag_id')->constrained('schedule_tags')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('poster')->nullable();
            $table->string('location')->nullable();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->boolean('is_full_day')->default(false);
            $table->unsignedInteger('quota')->default(0);
            $table->unsignedBigInteger('ticket_price')->default(0);
            $table->unsignedBigInteger('budget_proposed')->default(0);
            $table->boolean('is_public_registration')->default(true);
            $table->string('status', 20)->default('pending'); // draft, pending, approved, revision, rejected, completed
            $table->text('approval_notes')->nullable();
            $table->string('google_event_id')->nullable();
            $table->timestamps();

            $table->index(['cabinet_id', 'status', 'start_at', 'end_at']);
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('registration_code', 40)->unique();
            $table->string('name');
            $table->string('nim', 30);
            $table->string('email');
            $table->string('phone', 25);
            $table->unsignedBigInteger('amount_paid')->default(0);
            $table->string('payment_status', 20)->default('free'); // free, pending, paid, expired, failed
            $table->string('midtrans_order_id', 80)->nullable()->unique();
            $table->string('midtrans_snap_token')->nullable();
            $table->boolean('is_attended')->default(false);
            $table->dateTime('attended_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'nim']);
        });

        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabinet_id')->constrained('cabinets')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('location')->nullable();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('attendance_code', 20)->nullable()->unique();
            $table->dateTime('attendance_expires_at')->nullable();
            $table->longText('raw_notes')->nullable();
            $table->longText('ai_summary')->nullable();
            $table->json('action_items')->nullable();
            $table->string('google_event_id')->nullable();
            $table->timestamps();

            $table->index(['cabinet_id', 'start_at', 'end_at']);
        });

        Schema::create('meeting_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('hadir'); // hadir, izin, sakit, alfa
            $table->dateTime('checked_in_at')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['meeting_id', 'user_id']);
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabinet_id')->constrained('cabinets')->cascadeOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20); // income, expense
            $table->string('category', 60);
            $table->unsignedBigInteger('amount');
            $table->date('transaction_date');
            $table->text('description')->nullable();
            $table->string('receipt_image')->nullable();
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->timestamps();

            $table->index(['cabinet_id', 'type', 'transaction_date']);
        });

        Schema::create('cash_dues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabinet_id')->constrained('cabinets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('amount')->default(10000);
            $table->string('status', 20)->default('unpaid'); // unpaid, pending, paid
            $table->string('payment_method', 30)->nullable(); // manual, midtrans
            $table->string('proof_image')->nullable();
            $table->string('midtrans_order_id', 80)->nullable()->unique();
            $table->string('midtrans_snap_token')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['cabinet_id', 'user_id', 'month', 'year']);
        });

        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('category', 60)->default('Umum');
            $table->unsignedInteger('total_stock')->default(1);
            $table->unsignedInteger('available_stock')->default(1);
            $table->string('condition', 30)->default('baik'); // baik, rusak_ringan, rusak_berat
            $table->string('image')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_borrowable')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_code', 40)->unique();
            $table->foreignId('inventory_id')->constrained('inventories')->cascadeOnDelete();
            $table->string('borrower_name');
            $table->string('organization');
            $table->string('email');
            $table->string('phone', 25);
            $table->unsignedInteger('quantity')->default(1);
            $table->date('loan_date');
            $table->date('expected_return_date');
            $table->date('actual_return_date')->nullable();
            $table->text('purpose')->nullable();
            $table->string('status', 20)->default('pending'); // pending, approved, borrowed, returned, rejected
            $table->string('return_condition', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'expected_return_date']);
        });

        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabinet_id')->constrained('cabinets')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->default('outgoing'); // incoming, outgoing
            $table->string('category_code', 15)->default('EXT'); // INT, EXT, SK, UND
            $table->string('letter_number', 80)->unique();
            $table->string('subject');
            $table->string('sender_or_recipient');
            $table->date('letter_date');
            $table->longText('content')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        Schema::create('archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabinet_id')->constrained('cabinets')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('category', 40)->default('Lainnya'); // AD/ART, GBHO, Proposal, LPJ, MoU, Sertifikat, Lainnya
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->timestamps();
        });

        Schema::create('oprec_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabinet_id')->constrained('cabinets')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('requirements')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('oprec_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('oprec_batch_id')->constrained('oprec_batches')->cascadeOnDelete();
            $table->string('application_code', 40)->unique();
            $table->string('name');
            $table->string('nim', 30);
            $table->string('email');
            $table->string('phone', 25);
            $table->foreignId('first_division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->foreignId('second_division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->foreignId('accepted_division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->text('motivation')->nullable();
            $table->string('cv_path')->nullable();
            $table->string('ktm_path')->nullable();
            $table->string('status', 30)->default('submitted'); // submitted, document_passed, interview, accepted, rejected
            $table->unsignedTinyInteger('interview_score')->nullable();
            $table->text('interview_notes')->nullable();
            $table->foreignId('promoted_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('aspirations', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 40)->unique();
            $table->string('sender_name')->nullable();
            $table->string('sender_email')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->string('title');
            $table->text('content');
            $table->string('ai_category', 50)->nullable();
            $table->string('ai_sentiment', 30)->nullable();
            $table->string('ai_urgency', 30)->nullable();
            $table->string('status', 20)->default('received'); // received, reviewed, escalated, resolved
            $table->text('official_response')->nullable();
            $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('responded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 40)->default('Berita');
            $table->string('thumbnail')->nullable();
            $table->longText('content');
            $table->boolean('is_published')->default(true);
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('organization_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_settings');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('aspirations');
        Schema::dropIfExists('oprec_applications');
        Schema::dropIfExists('oprec_batches');
        Schema::dropIfExists('archives');
        Schema::dropIfExists('letters');
        Schema::dropIfExists('inventory_loans');
        Schema::dropIfExists('inventories');
        Schema::dropIfExists('cash_dues');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('meeting_attendances');
        Schema::dropIfExists('meetings');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('events');
        Schema::dropIfExists('schedule_tags');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('division_id');
            $table->dropColumn(['nim', 'phone', 'position', 'is_active']);
        });

        Schema::dropIfExists('divisions');
        Schema::dropIfExists('cabinets');
    }
};
