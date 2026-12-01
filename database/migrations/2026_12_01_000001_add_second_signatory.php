<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letter_types', function (Blueprint $table) {
            $table->foreignId('second_signatory_id')->nullable()->after('signatory_id')->constrained('signatories')->nullOnDelete();
        });

        Schema::table('letters', function (Blueprint $table) {
            $table->string('second_signatory_name')->nullable()->after('signatory_title');
            $table->string('second_signatory_title')->nullable()->after('second_signatory_name');
        });
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->dropColumn(['second_signatory_name', 'second_signatory_title']);
        });

        Schema::table('letter_types', function (Blueprint $table) {
            $table->dropConstrainedForeignId('second_signatory_id');
        });
    }
};
