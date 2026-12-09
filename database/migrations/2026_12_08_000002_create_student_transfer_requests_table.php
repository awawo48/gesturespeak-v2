<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_transfer_requests')) {
            Schema::create('student_transfer_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('from_teacher_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('to_teacher_id')->constrained('users')->cascadeOnDelete();
                $table->string('status', 20)->default('pending');
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
                $table->index(['student_id', 'status']);
                $table->index(['to_teacher_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_transfer_requests');
    }
};
