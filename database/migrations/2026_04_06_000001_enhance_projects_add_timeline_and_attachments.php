<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Enhance projects table ─────────────────────────────────────────
        Schema::table('projects', function (Blueprint $table) {
            $table->string('contract_number')->nullable()->after('code');
            $table->string('rfx_number')->nullable()->after('contract_number');
            $table->decimal('value_without_tax', 18, 2)->nullable()->after('contract_value');
            $table->decimal('value_with_tax', 18, 2)->nullable()->after('value_without_tax');
            // Timeline dates
            $table->date('sign_date')->nullable()->after('end_date');
            $table->date('kickoff_date')->nullable()->after('sign_date');
            $table->date('tcc_date')->nullable()->after('kickoff_date');
            $table->date('tcc2_date')->nullable()->after('tcc_date');
            $table->date('fac_date')->nullable()->after('tcc2_date');
            $table->date('pac_date')->nullable()->after('fac_date');
        });

        // ── Project attachments table ──────────────────────────────────────
        Schema::create('project_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_name');
            $table->string('document_type')->nullable();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_attachments');

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn([
                'contract_number', 'rfx_number',
                'value_without_tax', 'value_with_tax',
                'sign_date', 'kickoff_date',
                'tcc_date', 'tcc2_date', 'fac_date', 'pac_date',
            ]);
        });
    }
};
