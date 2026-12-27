<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('leads')) {
            Schema::table('leads', function (Blueprint $table) {
                if (!Schema::hasColumn('leads', 'crm_label')) {
                    $table->string('crm_label', 40)->default('new_unseen')->index()->after('status');
                }
                if (!Schema::hasColumn('leads', 'viewed_at')) {
                    $table->timestamp('viewed_at')->nullable()->after('crm_label');
                }
                if (!Schema::hasColumn('leads', 'last_called_at')) {
                    $table->timestamp('last_called_at')->nullable()->after('viewed_at');
                }
                if (!Schema::hasColumn('leads', 'last_call_duration_sec')) {
                    $table->unsignedInteger('last_call_duration_sec')->nullable()->after('last_called_at');
                }
                if (!Schema::hasColumn('leads', 'call_count')) {
                    $table->unsignedInteger('call_count')->default(0)->after('last_call_duration_sec');
                }
                if (!Schema::hasColumn('leads', 'last_remark')) {
                    $table->text('last_remark')->nullable()->after('call_count');
                }
            });

            // Backfill rich crm_label values from existing coarse status column
            DB::table('leads')->where('status', 'won')->update(['crm_label' => 'work_done']);
            DB::table('leads')->where('status', 'lost')->update(['crm_label' => 'not_interested']);
            DB::table('leads')->where('status', 'disqualified')->update(['crm_label' => 'dnc']);
            DB::table('leads')->where('status', 'contacted')->update(['crm_label' => 'called_talked']);
            DB::table('leads')->whereIn('status', ['verified', 'proposal_sent'])->update(['crm_label' => 'interested']);
        }

        if (!Schema::hasTable('lead_call_logs')) {
            Schema::create('lead_call_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('direction', 20)->default('outbound'); // outbound | inbound
                $table->string('label', 40)->nullable();
                $table->dateTime('started_at')->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->text('remark')->nullable();
                $table->dateTime('next_callback_at')->nullable();
                $table->timestamps();

                $table->index(['lead_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_call_logs');

        if (Schema::hasTable('leads')) {
            Schema::table('leads', function (Blueprint $table) {
                $drop = [];
                foreach (['crm_label', 'viewed_at', 'last_called_at', 'last_call_duration_sec', 'call_count', 'last_remark'] as $col) {
                    if (Schema::hasColumn('leads', $col)) {
                        $drop[] = $col;
                    }
                }
                if (!empty($drop)) {
                    $table->dropColumn($drop);
                }
            });
        }
    }
};
