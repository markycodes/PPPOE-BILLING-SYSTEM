<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('staff_role')->nullable()->after('is_admin');
        });

        Schema::create('pon_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('vendor')->default('Generic');
            $table->string('model')->nullable();
            $table->string('management_ip')->nullable();
            $table->string('location')->nullable();
            $table->unsignedSmallInteger('port_count')->default(1);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::table('subscribers', function (Blueprint $table) {
            $table->string('pon_port')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('telegram_chat_id')->nullable();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('category');
            $table->string('serial_number')->nullable()->unique();
            $table->string('status')->default('available');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('coverage_areas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('radius_meters')->default(500);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('router_backups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('kind');
            $table->string('file_path')->unique();
            $table->string('original_name')->nullable();
            $table->string('sha256', 64);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('router_backups');
        Schema::dropIfExists('coverage_areas');
        Schema::dropIfExists('inventory_items');

        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropColumn(['pon_port', 'latitude', 'longitude', 'telegram_chat_id']);
        });

        Schema::dropIfExists('pon_devices');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('staff_role');
        });
    }
};
