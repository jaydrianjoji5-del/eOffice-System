<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_access_requests', function (Blueprint $table) {
            $table->bigIncrements('Request_ID');
            $table->unsignedBigInteger('Document_ID');
            $table->unsignedBigInteger('Requester_ID');
            $table->string('Reason')->nullable();
            $table->enum('Status', ['Pending', 'Approved', 'Rejected'])->default('Pending');
            $table->unsignedBigInteger('Handled_By')->nullable();
            $table->timestamps();

            $table->foreign('Document_ID')
                ->references('Document_ID')
                ->on('documents')
                ->cascadeOnDelete();
            $table->foreign('Requester_ID')
                ->references('User_ID')
                ->on('users')
                ->cascadeOnDelete();
            $table->foreign('Handled_By')
                ->references('User_ID')
                ->on('users')
                ->nullOnDelete();
            $table->index(['Document_ID', 'Status']);
            $table->index(['Requester_ID', 'Status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_access_requests');
    }
};
