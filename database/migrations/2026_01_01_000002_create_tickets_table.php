<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();          // what customers use in URLs
            $table->date('queue_date');
            $table->unsignedInteger('number');            // 1, 2, 3 ... restarts every day
            $table->string('customer_name', 100);
            $table->string('status', 20)->default('waiting'); // waiting | serving | completed | skipped

            // Only one ticket can be "serving": this is 1 while serving and NULL otherwise.
            // UNIQUE allows many NULLs but only one 1, on both MySQL and PostgreSQL.
            $table->unsignedTinyInteger('serving_slot')->nullable()->unique();

            $table->foreignId('served_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('skipped_at')->nullable();
            $table->timestamps();

            $table->unique(['queue_date', 'number']);     // no duplicate numbers per day
            $table->index(['status', 'id']);              // "oldest waiting" and "people ahead" lookups
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
