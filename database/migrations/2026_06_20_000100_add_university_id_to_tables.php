<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that store university-specific data and need a university_id column.
     */
    private array $tables = [
        'users',
        'courses',
        'academic_groups',
        'academic_resources',
        'discussion_posts',
        'discussion_comments',
        'group_messages',
        'announcements',
        'notifications',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasColumn($table, 'university_id')) {
                Schema::table($table, function (Blueprint $blueprint) use ($table) {
                    $blueprint->unsignedBigInteger('university_id')
                        ->nullable()
                        ->after('id');
                    $blueprint->index('university_id', $table.'_university_id_index');
                });
            }
        }

        // Only fall back to a default university when there is pre-existing data
        // to migrate. Fresh installs (and the test database) stay clean.
        $hasExistingData = collect($this->tables)->contains(fn (string $table) => DB::table($table)->exists());

        if ($hasExistingData) {
            $defaultUniversityId = $this->ensureDefaultUniversity();

            foreach ($this->tables as $table) {
                DB::table($table)->whereNull('university_id')->update(['university_id' => $defaultUniversityId]);
            }
        }

        $this->relaxGlobalUniqueConstraints();
        $this->addScopedUniqueConstraints();
    }

    public function down(): void
    {
        $this->dropScopedUniqueConstraints();
        $this->restoreGlobalUniqueConstraints();

        foreach ($this->tables as $table) {
            if (Schema::hasColumn($table, 'university_id')) {
                Schema::table($table, function (Blueprint $blueprint) use ($table) {
                    $blueprint->dropIndex($table.'_university_id_index');
                    $blueprint->dropColumn('university_id');
                });
            }
        }
    }

    private function ensureDefaultUniversity(): int
    {
        $existing = DB::table('universities')->orderBy('id')->first();

        if ($existing) {
            return $existing->id;
        }

        return DB::table('universities')->insertGetId([
            'name' => 'Default University',
            'code' => 'DEFAULT',
            'domain' => null,
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function relaxGlobalUniqueConstraints(): void
    {
        $this->dropUniqueIfExists('courses', 'courses_code_unique');
        $this->dropUniqueIfExists('academic_groups', 'academic_groups_code_unique');
        $this->dropUniqueIfExists('users', 'users_reg_number_unique');
    }

    private function addScopedUniqueConstraints(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->unique(['university_id', 'code'], 'courses_university_code_unique');
        });

        Schema::table('academic_groups', function (Blueprint $table) {
            $table->unique(['university_id', 'code'], 'academic_groups_university_code_unique');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique(['university_id', 'reg_number'], 'users_university_reg_number_unique');
        });
    }

    private function dropScopedUniqueConstraints(): void
    {
        $this->dropUniqueIfExists('courses', 'courses_university_code_unique');
        $this->dropUniqueIfExists('academic_groups', 'academic_groups_university_code_unique');
        $this->dropUniqueIfExists('users', 'users_university_reg_number_unique');
    }

    private function restoreGlobalUniqueConstraints(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->unique('code', 'courses_code_unique');
        });

        Schema::table('academic_groups', function (Blueprint $table) {
            $table->unique('code', 'academic_groups_code_unique');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('reg_number', 'users_reg_number_unique');
        });
    }

    private function dropUniqueIfExists(string $table, string $index): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            // SQLite stores unique indexes; drop by index name when present.
            $exists = DB::table('sqlite_master')
                ->where('type', 'index')
                ->where('name', $index)
                ->exists();

            if ($exists) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropUnique($index));
            }

            return;
        }

        $exists = collect(DB::select(
            'SHOW INDEX FROM `'.$table.'` WHERE Key_name = ?',
            [$index],
        ))->isNotEmpty();

        if ($exists) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropUnique($index));
        }
    }
};
