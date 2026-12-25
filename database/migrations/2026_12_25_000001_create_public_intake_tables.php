<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('web_instructions', function (Blueprint $t) {
            $t->id(); $t->uuid('receipt')->unique(); $t->string('status')->index();
            $t->string('sender_email', 254)->index(); $t->json('payload');
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('case_id')->nullable()->unique()->constrained('crm_records')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('web_instruction_files', function (Blueprint $t) {
            $t->id(); $t->foreignId('instruction_id')->constrained('web_instructions')->cascadeOnDelete();
            $t->string('name'); $t->string('path')->unique(); $t->string('category'); $t->string('sha256', 64); $t->timestamps();
        });
        Schema::create('web_case_viewers', function (Blueprint $t) {
            $t->id(); $t->string('email', 254)->unique(); $t->timestamp('verified_at')->nullable(); $t->boolean('active')->default(true); $t->timestamps();
        });
        Schema::create('web_case_grants', function (Blueprint $t) {
            $t->id(); $t->foreignId('viewer_id')->constrained('web_case_viewers')->cascadeOnDelete();
            $t->foreignId('case_id')->constrained('crm_records')->cascadeOnDelete(); $t->timestamps();
            $t->unique(['viewer_id','case_id']);
        });
        Schema::create('web_viewer_tokens', function (Blueprint $t) {
            $t->id(); $t->foreignId('viewer_id')->constrained('web_case_viewers')->cascadeOnDelete();
            $t->string('digest',64)->unique(); $t->timestamp('expires_at')->index(); $t->timestamp('used_at')->nullable(); $t->timestamps();
        });
        Schema::create('web_public_events', function (Blueprint $t) {
            $t->id(); $t->foreignId('case_id')->constrained('crm_records')->cascadeOnDelete();
            $t->string('stage'); $t->timestamp('occurred_at'); $t->timestamps();
        });
        Schema::create('web_mail_outbox', function (Blueprint $t) {
            $t->id(); $t->string('recipient',254); $t->string('subject'); $t->text('encrypted_body');
            $t->unsignedInteger('attempts')->default(0); $t->timestamp('sent_at')->nullable(); $t->timestamp('available_at')->index(); $t->timestamps();
        });
    }
    public function down(): void
    {
        // Destructive rollback is intentionally not automated; never roll back against live case data.
        foreach (['web_mail_outbox','web_public_events','web_viewer_tokens','web_case_grants','web_case_viewers','web_instruction_files','web_instructions'] as $table) Schema::dropIfExists($table);
    }
};
