<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tickets')->whereNull('description')->update([
            'description' => '',
        ]);

        Schema::table('tickets', function (Blueprint $table) {
            $table->text('description')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
        });
    }
};
