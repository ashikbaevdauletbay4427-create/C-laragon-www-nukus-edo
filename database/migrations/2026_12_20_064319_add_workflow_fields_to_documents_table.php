PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            if (!Schema::hasColumn('documents', 'assignee_id')) {
                $table->foreignId('assignee_id')->nullable()->after('department_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('documents', 'due_at')) {
                $table->date('due_at')->nullable()->after('assignee_id');
            }
            if (!Schema::hasColumn('documents', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('status');
            }
            if (!Schema::hasColumn('documents', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('rejection_reason');
            }
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assignee_id');
            $table->dropColumn(['due_at', 'rejection_reason', 'completed_at']);
        });
    }
};