<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add vendor_id and po_reference to rfqs table
        Schema::table('rfqs', function (Blueprint $table) {
            $table->unsignedBigInteger('vendor_id')->nullable()->after('project_id');
            $table->string('po_reference', 255)->nullable()->after('vendor_id');
            $table->foreign('vendor_id')->references('id')->on('vendors')->nullOnDelete();
        });

        // Create rfq_attachments table
        Schema::create('rfq_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rfq_id');
            $table->string('file_name');
            $table->string('file_path', 500);
            $table->string('file_url', 500);
            $table->string('file_mime', 255)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('rfq_id')->references('id')->on('rfqs')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfq_attachments');
        Schema::table('rfqs', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn(['vendor_id', 'po_reference']);
        });
    }
};
