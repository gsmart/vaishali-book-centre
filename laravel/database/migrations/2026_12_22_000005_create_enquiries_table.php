<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            // Kept if the box is later deleted, so the enquiry history survives.
            $table->foreignId('box_id')->nullable()->constrained('boxes')->nullOnDelete();
            $table->string('box_code', 40)->nullable(); // snapshot of the code at enquiry time
            $table->string('name', 120);
            $table->string('email', 190)->nullable();
            $table->string('phone', 20);
            $table->unsignedInteger('quantity')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 12)->default('new')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
