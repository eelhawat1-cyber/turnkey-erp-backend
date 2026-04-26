<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Enhance vendors table ──────────────────────────────────────────
        Schema::table('vendors', function (Blueprint $table) {
            $table->enum('category', ['material','service','consultant','contractor','equipment','it'])
                  ->nullable()->after('name_ar');
            $table->string('logo_path')->nullable()->after('category');
            $table->json('phones')->nullable()->after('phone')
                  ->comment('Array of additional phone numbers');
            $table->json('emails')->nullable()->after('email')
                  ->comment('Array of additional email addresses');
            // Drop payment_terms (no longer used in vendor)
            $table->dropColumn('payment_terms');
        });

        // ── Vendor documents ──────────────────────────────────────────────
        Schema::create('vendor_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('document_name');
            $table->string('document_type')->nullable()
                  ->comment('e.g. commercial_register, vat_certificate, contract');
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // ── Enhance purchase_orders table ─────────────────────────────────
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('po_reference')->nullable()->after('po_number')
                  ->comment('Manual PO reference / contract number');
            $table->foreignId('rfq_id')->nullable()->after('po_reference')
                  ->constrained('rfqs')->nullOnDelete();
            $table->string('rfq_reference')->nullable()->after('rfq_id')
                  ->comment('Free-text RFQ reference');
        });

        // ── Modify purchase_order_items ────────────────────────────────────
        Schema::table('purchase_order_items', function (Blueprint $table) {
            // Make item_id nullable (manual entry allowed)
            $table->foreignId('item_id')->nullable()->change();
            // Make uom_id nullable
            $table->foreignId('uom_id')->nullable()->change();
            // Add manual item name
            $table->string('item_name')->nullable()->after('item_id');
            // Add unit field (free text)
            $table->string('unit')->nullable()->after('item_name');
        });

        // ── PO Payment Schedules ───────────────────────────────────────────
        Schema::create('po_payment_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('installment_number')->default(1);
            $table->decimal('percentage', 5, 2)->default(0)
                  ->comment('Percentage of total amount');
            $table->decimal('amount', 15, 2)->default(0);
            $table->date('due_date');
            $table->enum('status', ['pending','paid','overdue'])->default('pending');
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // ── PO Attachments ─────────────────────────────────────────────────
        Schema::create('po_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('description')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_attachments');
        Schema::dropIfExists('po_payment_schedules');

        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->dropColumn(['item_name', 'unit']);
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn(['po_reference', 'rfq_id', 'rfq_reference']);
        });

        Schema::dropIfExists('vendor_documents');

        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn(['category', 'logo_path', 'phones', 'emails']);
            $table->string('payment_terms')->nullable()->after('currency');
        });
    }
};
