<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('event_gallery') && ! Schema::hasTable('event_galleries')) {
            Schema::rename('event_gallery', 'event_galleries');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('event_galleries') && ! Schema::hasTable('event_gallery')) {
            Schema::rename('event_galleries', 'event_gallery');
        }
    }
};
