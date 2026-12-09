<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'school_name')) {
                    $table->string('school_name', 150)->nullable()->after('role');
                }
                if (! Schema::hasColumn('users', 'teacher_card_path')) {
                    $table->string('teacher_card_path', 255)->nullable()->after('school_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = array_filter(
                    ['school_name', 'teacher_card_path'],
                    fn (string $col) => Schema::hasColumn('users', $col)
                );
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
