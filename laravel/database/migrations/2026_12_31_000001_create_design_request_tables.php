<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_requests', function (Blueprint $table) {
            $table->id(); // also the public number, e.g. VBC-D0001
            $table->string('token', 64)->unique(); // the customer's private link
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // What the customer asked for.
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->string('email', 190)->nullable();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('style', 20)->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->unsignedBigInteger('budget_paise')->nullable();
            $table->date('needed_by')->nullable();
            $table->text('brief');
            $table->foreignId('preferred_designer_id')->nullable()->constrained('designer_profiles')->nullOnDelete();

            $table->string('status', 12)->default('new')->index();
            $table->string('previous_status', 12)->nullable(); // before it was cancelled
            $table->boolean('is_test')->default(false);

            // The designer sees this text, never the customer's own words or contact details.
            $table->foreignId('designer_id')->nullable()->constrained('designer_profiles')->nullOnDelete();
            $table->text('designer_brief')->nullable();

            // The quote.
            $table->unsignedBigInteger('price_paise')->nullable();
            $table->unsignedTinyInteger('advance_percent')->nullable();
            $table->unsignedTinyInteger('commission_percent')->nullable();
            $table->unsignedSmallInteger('days')->nullable();
            $table->unsignedTinyInteger('revisions')->nullable();
            $table->string('licence', 15)->nullable();
            $table->text('scope')->nullable();
            $table->string('deliverables', 500)->nullable();
            $table->text('terms')->nullable();
            $table->date('valid_until')->nullable();

            $table->timestamp('quoted_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->string('accepted_name', 120)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->date('due_on')->nullable();
            $table->unsignedTinyInteger('revisions_used')->default(0);
            $table->timestamp('design_approved_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('settled_at')->nullable(); // the designer was paid

            // For the "new activity" mark in the admin panel.
            $table->timestamp('last_incoming_at')->nullable();
            $table->timestamp('team_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('design_request_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_request_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('path')->nullable();       // on the private disk
            $table->string('url', 1000)->nullable();  // or a link, for files too large to upload
            $table->string('name');
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('customer_at')->nullable(); // shown to the customer since
            $table->timestamp('designer_at')->nullable(); // shown to the designer since
            $table->timestamps();
        });

        Schema::create('design_request_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_request_id')->constrained()->cascadeOnDelete();
            $table->string('thread', 10); // customer or designer: the two never see each other's
            $table->boolean('from_team');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        // Money received or returned, for design requests now and orders later.
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->morphs('payable');
            $table->bigInteger('amount_paise'); // negative: returned to the customer
            $table->string('method', 12);
            $table->string('reference', 120)->nullable();
            $table->date('paid_on');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable(); // entered by mistake
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('design_request_messages');
        Schema::dropIfExists('design_request_files');
        Schema::dropIfExists('design_requests');
    }
};
