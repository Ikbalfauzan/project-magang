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
        Schema::table('reklames', function (Blueprint $table) {
            $table->boolean('is_hidden')->default(false)->after('photo_path');
            $table->timestamp('hidden_at')->nullable()->after('is_hidden');
            $table->foreignId('hidden_by')->nullable()->after('hidden_at')->constrained('users')->nullOnDelete();

            $table->index('is_hidden');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reklames', function (Blueprint $table) {
            $table->dropForeign(['hidden_by']);
            $table->dropIndex(['is_hidden']);
            $table->dropColumn(['is_hidden', 'hidden_at', 'hidden_by']);
        });
    }
};
