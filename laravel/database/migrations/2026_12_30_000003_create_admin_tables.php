<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 80)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name');
            $table->nullableMorphs('subject');
            $table->string('description', 500);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        // Emails written by the site. html, text and raw are encrypted.
        Schema::create('outbox_messages', function (Blueprint $table) {
            $table->id();
            $table->string('sender');
            $table->string('recipient', 500);
            $table->string('subject', 500);
            $table->longText('html')->nullable();
            $table->longText('text')->nullable();
            $table->longText('raw')->nullable();
            $table->string('status', 12)->index();
            $table->string('error', 510)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_messages');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('settings');
    }
};
