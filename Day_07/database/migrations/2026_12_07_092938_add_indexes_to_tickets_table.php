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
        Schema::table('tickets', function (Blueprint $table) {
            $table->index(['status', 'priority', 'created_at', 'id'], 'tickets_status_priority_created_id_index');
            $table->index('priority', 'tickets_priority_index');
            $table->index(['created_at', 'id'], 'tickets_created_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('tickets_status_priority_created_id_index');
            $table->dropIndex('tickets_priority_index');
            $table->dropIndex('tickets_created_id_index');
        });
    }
};
