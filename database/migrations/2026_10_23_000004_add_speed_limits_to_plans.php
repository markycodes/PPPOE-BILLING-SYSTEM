<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->decimal('upload_mbps', 8, 2)->nullable();
            $table->decimal('download_mbps', 8, 2)->nullable();
        });

        DB::table('plans')->select(['id', 'speed'])->orderBy('id')->each(function (object $plan): void {
            if (preg_match('/^\s*(\d+(?:\.\d+)?)\s*(?:mbps|mb\/s|m)?\s*$/i', $plan->speed, $matches)) {
                DB::table('plans')->where('id', $plan->id)->update([
                    'upload_mbps' => $matches[1],
                    'download_mbps' => $matches[1],
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['upload_mbps', 'download_mbps']);
        });
    }
};
