<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('academic_groups')->whereNull('course_id')->delete();

            $courses = DB::table('courses')->orderBy('id')->get();

            foreach ($courses as $course) {
                $groups = DB::table('academic_groups')
                    ->where('course_id', $course->id)
                    ->orderBy('id')
                    ->get();

                $payload = [
                    'name' => "{$course->name} Academic Group",
                    'code' => "{$course->code}-GROUP",
                    'description' => "Auto-created academic group for {$course->name}.",
                    'study_year' => null,
                    'type' => 'class',
                    'joined' => true,
                    'accent' => 'primary',
                    'updated_at' => now(),
                ];

                if ($groups->isEmpty()) {
                    DB::table('academic_groups')->insert([
                        ...$payload,
                        'course_id' => $course->id,
                        'created_at' => now(),
                    ]);
                    continue;
                }

                $keep = $groups->first();
                DB::table('academic_groups')->where('id', $keep->id)->update($payload);

                $deleteIds = $groups->skip(1)->pluck('id');
                if ($deleteIds->isNotEmpty()) {
                    DB::table('academic_groups')->whereIn('id', $deleteIds)->delete();
                }
            }
        });

        Schema::table('academic_groups', function (Blueprint $table) {
            $table->unique('course_id', 'academic_groups_course_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('academic_groups', function (Blueprint $table) {
            $table->dropUnique('academic_groups_course_id_unique');
        });
    }
};
