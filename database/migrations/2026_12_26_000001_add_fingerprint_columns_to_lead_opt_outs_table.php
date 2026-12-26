<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_opt_outs', function (Blueprint $table) {
            if (!Schema::hasColumn('lead_opt_outs', 'place_id_hash')) {
                $table->string('place_id_hash', 64)->nullable()->unique()->after('phone_hash');
            }
            if (!Schema::hasColumn('lead_opt_outs', 'name_address_hash')) {
                $table->string('name_address_hash', 64)->nullable()->unique()->after('place_id_hash');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lead_opt_outs', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('lead_opt_outs', 'place_id_hash')) {
                $cols[] = 'place_id_hash';
            }
            if (Schema::hasColumn('lead_opt_outs', 'name_address_hash')) {
                $cols[] = 'name_address_hash';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
