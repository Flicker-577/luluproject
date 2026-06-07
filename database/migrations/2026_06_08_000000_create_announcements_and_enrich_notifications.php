<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->boolean('is_pinned')->default(true);
            $table->timestamps();
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->string('type', 50)->default('general')->after('user_id');
            $table->string('link')->nullable()->after('body');
            $table->foreignId('academic_group_id')->nullable()->after('link')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('academic_group_id');
            $table->dropColumn(['type', 'link']);
        });

        Schema::dropIfExists('announcements');
    }
};
