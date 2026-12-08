<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('number', 255)->unique();
            $table->text('subject');
            $table->text('description');
            $table->foreignId('category_id')->index()->constrained('categories', 'id')->cascadeOnDelete();
            $table->string('priority', 100)->default('low')->index();
            $table->string('status', 100);
            $table->foreignId('customer_id')->index()->constrained('users', 'id')->cascadeOnDelete();
            $table->foreignId('assigned_agent_id')->nullable()->index()->constrained('users', 'id')->cascadeOnDelete();
            $table->dateTime('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
