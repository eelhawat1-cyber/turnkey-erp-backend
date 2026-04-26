<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->string('bank_name',       150)->nullable()->after('contacts');
            $table->string('account_name',    255)->nullable()->after('bank_name');
            $table->string('account_number',  100)->nullable()->after('account_name');
            $table->string('iban',            50) ->nullable()->after('account_number');
            $table->string('swift_code',      20) ->nullable()->after('iban');
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn(['bank_name','account_name','account_number','iban','swift_code']);
        });
    }
};
