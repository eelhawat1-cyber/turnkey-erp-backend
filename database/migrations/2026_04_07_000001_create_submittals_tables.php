<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submittals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sn')->default(1);
            $table->string('family', 50)->default('General');
            $table->string('ref_no', 255)->nullable();
            $table->text('description');
            $table->string('last_status', 100)->nullable();
            $table->date('submit_date')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'sn']);
        });

        Schema::create('submittal_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submittal_id')->constrained()->cascadeOnDelete();
            $table->string('rev_number', 50)->nullable();
            $table->date('send_date')->nullable();
            $table->date('reply_date')->nullable();
            $table->string('reply_status', 100)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('submittal_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revision_id')->constrained('submittal_revisions')->cascadeOnDelete();
            $table->string('attachment_type', 10)->default('send');
            $table->string('document_name', 255);
            $table->string('file_name', 255);
            $table->string('file_path', 500);
            $table->string('file_mime', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
        });

        Schema::create('submittal_audit_trails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submittal_id')->constrained()->cascadeOnDelete();
            $table->string('action', 255);
            $table->string('by_name', 255)->default('User');
            $table->timestamp('occurred_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submittal_audit_trails');
        Schema::dropIfExists('submittal_attachments');
        Schema::dropIfExists('submittal_revisions');
        Schema::dropIfExists('submittals');
    }
};
