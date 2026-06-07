<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('academic_group_user', 'last_read_at')) {
            Schema::table('academic_group_user', function (Blueprint $table) {
                if (Schema::hasColumn('academic_group_user', 'left_at')) {
                    $table->timestamp('last_read_at')->nullable()->after('left_at');
                } else {
                    $table->timestamp('last_read_at')->nullable()->after('user_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('academic_group_user', 'last_read_at')) {
            Schema::table('academic_group_user', function (Blueprint $table) {
                $table->dropColumn('last_read_at');
            });
        }
    }
};
