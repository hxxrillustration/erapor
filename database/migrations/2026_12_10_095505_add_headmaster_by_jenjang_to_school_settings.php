<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->string('headmaster_name_sd')->nullable()->after('headmaster_name');
            $table->string('headmaster_name_smp')->nullable()->after('headmaster_name_sd');
            $table->string('headmaster_nip_sd')->nullable()->after('headmaster_name_smp');
            $table->string('headmaster_nip_smp')->nullable()->after('headmaster_nip_sd');
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->dropColumn(['headmaster_name_sd', 'headmaster_name_smp', 'headmaster_nip_sd', 'headmaster_nip_smp']);
        });
    }
};
