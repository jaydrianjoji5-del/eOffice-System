<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_comments', function (Blueprint $table) {
            $table->bigIncrements('Comment_ID');
            $table->unsignedBigInteger('Document_ID');
            $table->unsignedBigInteger('User_ID');
            $table->text('Message');
            $table->timestamps();

            $table->foreign('Document_ID')
                ->references('Document_ID')
                ->on('documents')
                ->cascadeOnDelete();
            $table->foreign('User_ID')
                ->references('User_ID')
                ->on('users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_comments');
    }
};
