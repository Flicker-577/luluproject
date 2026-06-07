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
            $table->string('reg_number', 50)->nullable()->unique()->after('email');
            $table->string('course')->nullable()->after('password');
            $table->string('year')->nullable()->after('course');
            $table->string('class_group')->nullable()->after('year');
            $table->string('role')->default('Student')->after('class_group');
            $table->string('avatar', 8)->nullable()->after('role');
            $table->text('bio')->nullable()->after('avatar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['reg_number']);
            $table->dropColumn(['reg_number', 'course', 'year', 'class_group', 'role', 'avatar', 'bio']);
        });
    }
};
