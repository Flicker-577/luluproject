<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_resources', function (Blueprint $table) {
            $table->foreignId('group_message_id')
                ->nullable()
                ->after('user_id')
                ->constrained('group_messages')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('academic_resources', function (Blueprint $table) {
            $table->dropConstrainedForeignId('group_message_id');
        });
    }
};
