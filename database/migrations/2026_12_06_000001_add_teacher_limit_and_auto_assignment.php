<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('system_settings')) {
            Schema::create('system_settings', function (Blueprint $table) {
                $table->string('key', 100)->primary();
                $table->string('value', 255)->nullable();
                $table->timestamps();
            });

            DB::table('system_settings')->insertOrIgnore([
                'key' => 'max_teachers',
                'value' => '5',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('student_guardians') && ! Schema::hasColumn('student_guardians', 'is_auto_assigned')) {
            Schema::table('student_guardians', function (Blueprint $table) {
                $table->boolean('is_auto_assigned')->default(false)->after('relationship');
            });

            // Treat existing legacy teacher links as auto-assigned so rebalancing works cleanly on existing data.
            DB::table('student_guardians')
                ->where('relationship', 'teacher')
                ->update(['is_auto_assigned' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_guardians') && Schema::hasColumn('student_guardians', 'is_auto_assigned')) {
            Schema::table('student_guardians', function (Blueprint $table) {
                $table->dropColumn('is_auto_assigned');
            });
        }

        Schema::dropIfExists('system_settings');
    }
};
