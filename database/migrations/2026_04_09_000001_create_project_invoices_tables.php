<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Contract / billing config per project ─────────────────────────
        Schema::create('project_invoice_configs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('company_id');
            $table->decimal('contract_value',    15, 2)->default(0);
            $table->decimal('variation_total',   15, 2)->default(0);
            $table->decimal('retention_pct',      5, 2)->default(0);
            $table->decimal('retention_released', 15, 2)->default(0);
            $table->date('retention_expected')->nullable();
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
            $table->unique('project_id');
        });

        // ── Billing milestones ─────────────────────────────────────────────
        Schema::create('project_invoice_milestones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('company_id');
            $table->string('name');
            $table->decimal('percentage',     5, 2)->default(0);
            $table->decimal('expected_value', 15, 2)->default(0);
            $table->date('planned_date')->nullable();
            $table->date('actual_date')->nullable();
            $table->date('collection_date')->nullable();
            $table->enum('status', ['planned', 'invoiced', 'collected', 'delayed'])->default('planned');
            $table->unsignedBigInteger('linked_invoice_id')->nullable();
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
        });

        // ── Invoices ───────────────────────────────────────────────────────
        Schema::create('project_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('company_id');
            $table->string('invoice_number');
            $table->unsignedBigInteger('milestone_id')->nullable();
            $table->decimal('value',            15, 2)->default(0);
            $table->decimal('tax_pct',           5, 2)->default(15);
            $table->decimal('total_with_tax',   15, 2)->default(0);
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->enum('status', ['draft', 'sent', 'partial', 'paid', 'overdue', 'cancelled'])->default('draft');
            $table->decimal('collected_amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->json('attachments')->nullable();
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
            $table->foreign('milestone_id')->references('id')->on('project_invoice_milestones')->onDelete('set null');
        });

        // ── Payments ───────────────────────────────────────────────────────
        Schema::create('project_invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('company_id');
            $table->decimal('amount', 15, 2);
            $table->date('date');
            $table->enum('method', ['bank_transfer', 'check', 'cash', 'other'])->default('bank_transfer');
            $table->string('ref')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('invoice_id')->references('id')->on('project_invoices')->onDelete('cascade');
            $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_invoice_payments');
        Schema::dropIfExists('project_invoices');
        Schema::dropIfExists('project_invoice_milestones');
        Schema::dropIfExists('project_invoice_configs');
    }
};
