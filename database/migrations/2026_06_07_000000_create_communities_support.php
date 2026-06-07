<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_groups', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('course_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('academic_group_user', function (Blueprint $table) {
            $table->timestamp('left_at')->nullable()->after('user_id');
        });

        Schema::create('community_class_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_id')->constrained('academic_groups')->cascadeOnDelete();
            $table->foreignId('class_group_id')->constrained('academic_groups')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['community_id', 'class_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_class_groups');

        Schema::table('academic_group_user', function (Blueprint $table) {
            $table->dropColumn('left_at');
        });

        Schema::table('academic_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
    }
};
