<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->enum('Status', [
                'Draft',
                'Pending',
                'Approved',
                'Authorized',
                'Rejected',
            ])->default('Pending')->change();
        });
    }

    public function down(): void
    {
        DB::table('documents')
            ->where('Status', 'Draft')
            ->update(['Status' => 'Pending']);

        Schema::table('documents', function (Blueprint $table) {
            $table->enum('Status', [
                'Pending',
                'Approved',
                'Authorized',
                'Rejected',
            ])->default('Pending')->change();
        });
    }
};
