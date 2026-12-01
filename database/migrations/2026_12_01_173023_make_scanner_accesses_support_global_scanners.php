<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scanner_accesses', function (Blueprint $table): void {
            $table->foreignId('event_id')->nullable()->change();
            $table->timestamp('expires_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('scanner_accesses')->whereNull('event_id')->orWhereNull('expires_at')->exists()) {
            throw new RuntimeException('Cannot require an event and expiry while global scanner access records exist.');
        }

        Schema::table('scanner_accesses', function (Blueprint $table): void {
            $table->foreignId('event_id')->nullable(false)->change();
            $table->timestamp('expires_at')->nullable(false)->change();
        });
    }
};
