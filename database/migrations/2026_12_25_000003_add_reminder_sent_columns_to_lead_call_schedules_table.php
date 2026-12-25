<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_call_schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('lead_call_schedules', 'email_reminded_at')) {
                $table->timestamp('email_reminded_at')->nullable()->after('completed_at');
            }
            if (!Schema::hasColumn('lead_call_schedules', 'push_reminded_at')) {
                $table->timestamp('push_reminded_at')->nullable()->after('email_reminded_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lead_call_schedules', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('lead_call_schedules', 'email_reminded_at')) {
                $cols[] = 'email_reminded_at';
            }
            if (Schema::hasColumn('lead_call_schedules', 'push_reminded_at')) {
                $cols[] = 'push_reminded_at';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
