<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_deliveries', function (Blueprint $t) {
            $t->id();
            $t->string('event_key', 64);
            $t->foreignId('source_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('channel', 16);
            $t->string('destination')->nullable();
            $t->string('title');
            $t->text('body');
            $t->string('status', 24)->default('queued')->index();
            $t->unsignedInteger('attempts')->default(0);
            $t->string('provider_reference')->nullable();
            $t->string('error_code')->nullable();
            $t->timestamp('available_at')->nullable()->index();
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->unique(['event_key', 'channel']);
            $t->index(['user_id', 'channel', 'read_at']);
        });
        Schema::create('advisories', function (Blueprint $t) {
            $t->id();
            $t->string('type', 24);
            $t->string('title', 160);
            $t->text('message');
            $t->string('severity', 16)->default('info');
            $t->timestamp('starts_at');
            $t->timestamp('ends_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });
        Schema::create('advisory_service_area', function (Blueprint $t) {
            $t->foreignId('advisory_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_area_id')->constrained()->restrictOnDelete();
            $t->primary(['advisory_id', 'service_area_id']);
        });
        Schema::table('customers', function (Blueprint $t) {
            $t->foreignId('service_area_id')->nullable()->constrained()->restrictOnDelete();
        });
        Schema::create('system_settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::table('customers', fn (Blueprint $t) => $t->dropConstrainedForeignId('service_area_id'));
        Schema::dropIfExists('advisory_service_area');
        Schema::dropIfExists('advisories');
        Schema::dropIfExists('message_deliveries');
    }
};
