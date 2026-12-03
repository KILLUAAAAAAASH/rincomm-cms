<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_order_technician', function (Blueprint $t) {
            $t->foreignId('job_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('technician_id')->constrained()->cascadeOnDelete();
            $t->primary(['job_order_id', 'technician_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_order_technician');
    }
};
