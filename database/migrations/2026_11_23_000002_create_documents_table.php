<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->bigIncrements('Document_ID');
            $table->string('Title');
            $table->enum('Types', [
                'Internal Memo (Informational)',
                'Internal Memo (Actionable)',
                'External Letter',
            ]);
            $table->text('Description')->nullable();
            $table->string('File_Path')->nullable();
            $table->enum('Status', [
                'Pending',
                'Approved',
                'Authorized',
                'Rejected',
            ])->default('Pending');
            $table->text('Revision_Notes')->nullable();
            $table->unsignedBigInteger('Uploaded_By');
            $table->unsignedBigInteger('Approved_By')->nullable();
            $table->timestamps();

            $table->foreign('Uploaded_By')
                ->references('User_ID')
                ->on('users')
                ->restrictOnDelete();
            $table->foreign('Approved_By')
                ->references('User_ID')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
