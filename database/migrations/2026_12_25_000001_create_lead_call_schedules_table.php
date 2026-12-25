<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_call_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('scheduled_date')->index();
            $table->time('scheduled_time');
            $table->dateTime('scheduled_at')->index();
            $table->unsignedSmallInteger('remind_before_minutes')->default(15);
            $table->enum('status', ['pending', 'completed', 'missed', 'rescheduled', 'cancelled'])
                ->default('pending')
                ->index();
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])
                ->default('normal');
            $table->enum('call_type', ['phone', 'whatsapp', 'video', 'follow_up'])
                ->default('phone');
            $table->text('notes')->nullable();
            $table->text('outcome')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
            $table->index(['scheduled_date', 'scheduled_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_call_schedules');
    }
};
