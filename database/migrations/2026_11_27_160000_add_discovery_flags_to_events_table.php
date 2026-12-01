<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->boolean('is_trending')->default(false)->after('is_popular');
            $table->boolean('is_demo')->default(false)->after('is_trending');
            $table->index(['is_trending', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropIndex(['is_trending', 'status']);
            $table->dropColumn(['is_trending', 'is_demo']);
        });
    }
};
