<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('fcm_token')->nullable()->after('role');
            $table->boolean('is_verified')->default(false)->after('fcm_token');
            $table->boolean('is_registered')->default(false)->after('is_verified');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            \Illuminate\Support\Facades\DB::statement('ALTER TABLE users MODIFY name VARCHAR(255) NULL');
            \Illuminate\Support\Facades\DB::statement('ALTER TABLE users MODIFY password VARCHAR(255) NULL');
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('name')->nullable()->change();
                $table->string('password')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['fcm_token', 'is_verified', 'is_registered']);
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            \Illuminate\Support\Facades\DB::statement('ALTER TABLE users MODIFY name VARCHAR(255) NOT NULL');
            \Illuminate\Support\Facades\DB::statement('ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL');
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('name')->nullable(false)->change();
                $table->string('password')->nullable(false)->change();
            });
        }
    }
};
