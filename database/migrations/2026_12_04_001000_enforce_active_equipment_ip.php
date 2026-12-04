<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $active = DB::table('equipment_assignments')->whereNull('released_at')->whereNotNull('ip_address');
        $seen = [];
        foreach ((clone $active)->orderBy('id')->cursor() as $row) {
            $packed = @inet_pton($row->ip_address);
            if ($packed === false || isset($seen[bin2hex($packed)])) {
                throw new RuntimeException("Review active IP on equipment assignment {$row->id} before migrating.");
            }
            $seen[bin2hex($packed)] = true;
        }
        foreach ((clone $active)->orderBy('id')->lazyById() as $row) {
            DB::table('equipment_assignments')->where('id', $row->id)->update(['ip_address' => inet_ntop(inet_pton($row->ip_address))]);
        }
        Schema::table('equipment_assignments', function (Blueprint $table) {
            $table->string('active_ip', 45)->nullable()->virtualAs('CASE WHEN released_at IS NULL THEN ip_address ELSE NULL END');
            $table->unique('active_ip', 'equipment_active_ip_unique');
        });
    }

    public function down(): void
    {
        Schema::table('equipment_assignments', fn (Blueprint $table) => $table->dropUnique('equipment_active_ip_unique'));
        Schema::table('equipment_assignments', fn (Blueprint $table) => $table->dropColumn('active_ip'));
    }
};
