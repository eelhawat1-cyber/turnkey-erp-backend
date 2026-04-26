<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rfqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('rfq_number')->unique();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->date('issue_date');
            $table->date('deadline');
            $table->string('currency', 3)->default('SAR');
            $table->text('terms')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['draft','sent','partially_quoted','fully_quoted','awarded','cancelled'])->default('draft');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rfq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->foreignId('uom_id')->constrained('units_of_measure');
            $table->decimal('quantity', 15, 3);
            $table->text('specifications')->nullable();
            $table->timestamps();
        });

        Schema::create('rfq_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['invited','quoted','declined','awarded','rejected'])->default('invited');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('quoted_at')->nullable();
            $table->timestamps();
            $table->unique(['rfq_id', 'vendor_id']);
        });

        Schema::create('rfq_quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rfq_vendor_id')->constrained('rfq_vendors')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained();
            $table->string('quotation_reference')->nullable();
            $table->date('quotation_date');
            $table->date('validity_date')->nullable();
            $table->string('payment_terms')->nullable();
            $table->string('delivery_terms')->nullable();
            $table->integer('delivery_days')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_awarded')->default(false);
            $table->timestamps();
        });

        Schema::create('rfq_quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_quotation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rfq_item_id')->constrained('rfq_items')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->decimal('unit_price', 15, 4);
            $table->decimal('quantity', 15, 3);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(15);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfq_quotation_items');
        Schema::dropIfExists('rfq_quotations');
        Schema::dropIfExists('rfq_vendors');
        Schema::dropIfExists('rfq_items');
        Schema::dropIfExists('rfqs');
    }
};
