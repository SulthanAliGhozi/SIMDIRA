<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('elections') && ! Schema::hasColumn('elections', 'voter_scope')) {
            Schema::table('elections', function (Blueprint $table) {
                $table->string('voter_scope', 30)->default('all')->after('show_live_results');
            });
        }

        if (Schema::hasTable('election_candidates') && ! Schema::hasColumn('election_candidates', 'work_programs')) {
            Schema::table('election_candidates', function (Blueprint $table) {
                $table->json('work_programs')->nullable()->after('mission');
            });
        }

        if (Schema::hasTable('election_votes')) {
            Schema::table('election_votes', function (Blueprint $table) {
                if (! Schema::hasColumn('election_votes', 'receipt_code')) {
                    $table->string('receipt_code', 40)->nullable()->unique()->after('voter_name');
                }
                if (! Schema::hasColumn('election_votes', 'voter_unit')) {
                    $table->string('voter_unit', 80)->nullable()->after('receipt_code');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('election_votes')) {
            Schema::table('election_votes', function (Blueprint $table) {
                if (Schema::hasColumn('election_votes', 'receipt_code')) {
                    $table->dropUnique(['receipt_code']);
                    $table->dropColumn('receipt_code');
                }
                if (Schema::hasColumn('election_votes', 'voter_unit')) {
                    $table->dropColumn('voter_unit');
                }
            });
        }
        if (Schema::hasTable('election_candidates') && Schema::hasColumn('election_candidates', 'work_programs')) {
            Schema::table('election_candidates', function (Blueprint $table) {
                $table->dropColumn('work_programs');
            });
        }
        if (Schema::hasTable('elections') && Schema::hasColumn('elections', 'voter_scope')) {
            Schema::table('elections', function (Blueprint $table) {
                $table->dropColumn('voter_scope');
            });
        }
    }
};
