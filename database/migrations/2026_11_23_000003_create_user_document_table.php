<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_document', function (Blueprint $table) {
            $table->unsignedBigInteger('User_ID');
            $table->unsignedBigInteger('Document_ID');
            $table->primary(['User_ID', 'Document_ID']);

            $table->foreign('User_ID')
                ->references('User_ID')
                ->on('users')
                ->cascadeOnDelete();
            $table->foreign('Document_ID')
                ->references('Document_ID')
                ->on('documents')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_document');
    }
};
