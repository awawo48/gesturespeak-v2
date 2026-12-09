<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exercises') && ! Schema::hasColumn('exercises', 'camera_items')) {
            Schema::table('exercises', function (Blueprint $table) {
                $table->json('camera_items')->nullable()->after('items');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('exercises') && Schema::hasColumn('exercises', 'camera_items')) {
            Schema::table('exercises', function (Blueprint $table) {
                $table->dropColumn('camera_items');
            });
        }
    }
};
