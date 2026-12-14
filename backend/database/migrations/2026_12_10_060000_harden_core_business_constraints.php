<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('event_registrations') && ! Schema::hasColumn('event_registrations', 'payment_expires_at')) {
            Schema::table('event_registrations', function (Blueprint $table) {
                $table->timestamp('payment_expires_at')->nullable()->after('payment_status');
            });
        }

        if (Schema::hasTable('transactions')) {
            // Bersihkan duplikat (reference_type, reference_id) jika pernah ada sebelum pasang unique index
            $dups = DB::table('transactions')
                ->select('reference_type', 'reference_id', DB::raw('MIN(id) as keep_id'))
                ->whereNotNull('reference_type')
                ->whereNotNull('reference_id')
                ->groupBy('reference_type', 'reference_id')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($dups as $dup) {
                DB::table('transactions')
                    ->where('reference_type', $dup->reference_type)
                    ->where('reference_id', $dup->reference_id)
                    ->where('id', '!=', $dup->keep_id)
                    ->delete();
            }

            if (! Schema::hasIndex('transactions', 'transactions_reference_unique')) {
                Schema::table('transactions', function (Blueprint $table) {
                    $table->unique(['reference_type', 'reference_id'], 'transactions_reference_unique');
                });
            }
        }

        if (Schema::hasTable('oprec_applications')) {
            $dups = DB::table('oprec_applications')
                ->select('oprec_batch_id', 'nim', DB::raw('MIN(id) as keep_id'))
                ->groupBy('oprec_batch_id', 'nim')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($dups as $dup) {
                DB::table('oprec_applications')
                    ->where('oprec_batch_id', $dup->oprec_batch_id)
                    ->where('nim', $dup->nim)
                    ->where('id', '!=', $dup->keep_id)
                    ->delete();
            }

            if (! Schema::hasIndex('oprec_applications', 'oprec_batch_nim_unique')) {
                Schema::table('oprec_applications', function (Blueprint $table) {
                    $table->unique(['oprec_batch_id', 'nim'], 'oprec_batch_nim_unique');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('oprec_applications') && Schema::hasIndex('oprec_applications', 'oprec_batch_nim_unique')) {
            Schema::table('oprec_applications', function (Blueprint $table) {
                $table->dropUnique('oprec_batch_nim_unique');
            });
        }

        if (Schema::hasTable('transactions') && Schema::hasIndex('transactions', 'transactions_reference_unique')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropUnique('transactions_reference_unique');
            });
        }

        if (Schema::hasTable('event_registrations') && Schema::hasColumn('event_registrations', 'payment_expires_at')) {
            Schema::table('event_registrations', function (Blueprint $table) {
                $table->dropColumn('payment_expires_at');
            });
        }
    }
};
