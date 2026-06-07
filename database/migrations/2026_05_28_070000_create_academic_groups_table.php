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
        Schema::create('academic_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('code', 50)->unique();
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('study_year')->nullable();
            $table->string('type', 30)->default('class');
            $table->boolean('joined')->default(false);
            $table->string('accent', 30)->default('primary');
            $table->timestamps();
        });

        Schema::create('academic_group_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['academic_group_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_group_user');
        Schema::dropIfExists('academic_groups');
    }
};
