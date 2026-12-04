<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->bigIncrements('Task_ID');
            $table->text('Task_Description');
            $table->enum('Status', [
                'Assigned',
                'In Progress',
                'Completed',
                'Verified',
            ])->default('Assigned');
            $table->unsignedBigInteger('User_ID');
            $table->timestamps();

            $table->foreign('User_ID')
                ->references('User_ID')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
