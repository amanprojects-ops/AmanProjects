<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('services')) {
            return;
        }

        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'title_hi')) {
                $table->string('title_hi', 200)->nullable()->after('title');
            }
            if (!Schema::hasColumn('services', 'description_hi')) {
                $table->text('description_hi')->nullable()->after('desc');
            }
            if (!Schema::hasColumn('services', 'accent_color')) {
                $table->string('accent_color', 20)->nullable()->default('#ff6600')->after('color');
            }
            if (!Schema::hasColumn('services', 'icon')) {
                $table->string('icon', 100)->nullable()->default('fa-solid fa-layer-group')->after('icon_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('services')) {
            return;
        }

        Schema::table('services', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('services', 'title_hi') ? 'title_hi' : null,
                Schema::hasColumn('services', 'description_hi') ? 'description_hi' : null,
                Schema::hasColumn('services', 'accent_color') ? 'accent_color' : null,
                Schema::hasColumn('services', 'icon') ? 'icon' : null,
            ]));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
