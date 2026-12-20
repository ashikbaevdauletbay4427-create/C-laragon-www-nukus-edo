<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            if (!Schema::hasColumn('documents', 'first_viewed_at')) {
                $table->timestamp('first_viewed_at')->nullable()->after('file_path');
            }
            if (!Schema::hasColumn('documents', 'viewed_by')) {
                $table->foreignId('viewed_by')->nullable()->after('first_viewed_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('documents', 'response_note')) {
                $table->text('response_note')->nullable()->after('rejection_reason');
            }
            if (!Schema::hasColumn('documents', 'responded_at')) {
                $table->timestamp('responded_at')->nullable()->after('response_note');
            }
            if (!Schema::hasColumn('documents', 'responded_by')) {
                $table->foreignId('responded_by')->nullable()->after('responded_at')->constrained('users')->nullOnDelete();
            }
        });

        if (!Schema::hasTable('document_attachments')) {
            Schema::create('document_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('document_id')->constrained()->cascadeOnDelete();
                $table->string('kind', 20)->default('incoming'); // incoming | response
                $table->string('original_name');
                $table->string('file_path');
                $table->string('mime_type')->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_attachments');

        Schema::table('documents', function (Blueprint $table) {
            if (Schema::hasColumn('documents', 'viewed_by')) {
                $table->dropConstrainedForeignId('viewed_by');
            }
            if (Schema::hasColumn('documents', 'responded_by')) {
                $table->dropConstrainedForeignId('responded_by');
            }
            $columns = array_filter(
                ['first_viewed_at', 'response_note', 'responded_at'],
                fn ($col) => Schema::hasColumn('documents', $col)
            );
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};