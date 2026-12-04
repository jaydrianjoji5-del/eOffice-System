<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
                'Viewer',
            ])->default('Assignee')->change();
        });
    }

    public function down(): void
    {
        DB::table('user_document')
            ->where('access_role', 'Viewer')
            ->update(['access_role' => 'Assignee']);

        Schema::table('user_document', function (Blueprint $table) {
            $table->enum('access_role', [
                'Author',
                'Collaborator',
                'Assignee',
            ])->default('Assignee')->change();
        });
    }
};
