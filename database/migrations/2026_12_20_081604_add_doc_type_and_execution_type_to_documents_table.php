<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            if (!Schema::hasColumn('documents', 'doc_type')) {
                $table->string('doc_type')->default('xat')->after('category');
            }

            if (!Schema::hasColumn('documents', 'execution_type')) {
                $table->string('execution_type')->default('bajarish_uchun')->after('doc_type');
            }

            if (Schema::hasColumn('documents', 'deadline')) {
                $table->date('deadline')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            if (Schema::hasColumn('documents', 'doc_type')) {
                $table->dropColumn('doc_type');
            }

            if (Schema::hasColumn('documents', 'execution_type')) {
                $table->dropColumn('execution_type');
            }
        });
    }
};