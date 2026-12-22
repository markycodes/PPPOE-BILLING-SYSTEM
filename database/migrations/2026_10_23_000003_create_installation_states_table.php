<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installation_states', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->timestamp('completed_at')->nullable();
        });

        DB::table('installation_states')->insert([
            'id' => 1,
            'completed_at' => null,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('installation_states');
    }
};
