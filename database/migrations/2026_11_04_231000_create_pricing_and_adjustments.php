<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addon_services', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120)->unique();
            $t->decimal('price', 10, 2);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('invoice_adjustments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $t->uuid('request_key')->unique();
            $t->string('type', 16);
            $t->decimal('amount', 10, 2);
            $t->text('reason');
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_adjustments');
        Schema::dropIfExists('addon_services');
    }
};
