<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_document', function (Blueprint $table) {
            $table->enum('access_role', [
                'Author',
                'Collaborator',
                'Assignee',
            ])->default('Assignee');
        });
    }

    public function down(): void
    {
        Schema::table('user_document', function (Blueprint $table) {
            $table->dropColumn('access_role');
        });
    }
};
