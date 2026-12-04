<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_task', function (Blueprint $table) {
            $table->unsignedBigInteger('Document_ID');
            $table->unsignedBigInteger('Task_ID');
            $table->primary(['Document_ID', 'Task_ID']);

            $table->foreign('Document_ID')
                ->references('Document_ID')
                ->on('documents')
                ->cascadeOnDelete();
            $table->foreign('Task_ID')
                ->references('Task_ID')
                ->on('tasks')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_task');
    }
};
