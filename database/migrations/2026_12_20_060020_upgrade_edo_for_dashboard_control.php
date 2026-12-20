<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            if (!Schema::hasColumn('departments', 'code')) {
                $table->string('code', 32)->nullable()->after('name');
            }
            if (!Schema::hasColumn('departments', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('code');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'department_id')) {
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role', 32)->default('staff'); // admin, director, head, staff
            }
            if (!Schema::hasColumn('users', 'position')) {
                $table->string('position')->nullable();
            }
        });

        Schema::table('documents', function (Blueprint $table) {
            if (!Schema::hasColumn('documents', 'department_id')) {
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            }
            if (!Schema::hasColumn('documents', 'assignee_id')) {
                $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('documents', 'category')) {
                $table->string('category', 32)->default('funksional'); // rektorat, funksional, qoshimcha
            }
            if (!Schema::hasColumn('documents', 'priority')) {
                $table->string('priority', 20)->default('orta'); // past, orta, yuqori, kritik
            }
            if (!Schema::hasColumn('documents', 'due_at')) {
                $table->timestamp('due_at')->nullable();
            }
            if (!Schema::hasColumn('documents', 'kanban_stage')) {
                $table->string('kanban_stage', 24)->default('kelib_tushgan'); // kelib_tushgan, qabul_qilingan, yuborilgan, yakunlangan
            }
        });
    }

    public function down(): void
    {
        // Ixtiyoriy rollback
    }
};