<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('category', [
                'buyruq', 'ariza', 'bildirishnoma', 'xat', 'hisobot', 'bayonnoma', 'ejurnal'
            ])->default('bildirishnoma');
            $table->string('file_path');
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->enum('status', ['kutilmoqda', 'ijroda', 'tasdiqlandi', 'rad_etildi'])->default('kutilmoqda');
            $table->date('deadline')->nullable();
            $table->string('qr_code')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};