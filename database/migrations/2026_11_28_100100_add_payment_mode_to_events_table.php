<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->string('payment_mode', 32)->default('free')->after('status');
        });

        DB::table('events')
            ->whereExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('ticket_types')
                    ->whereColumn('ticket_types.event_id', 'events.id')
                    ->where('ticket_types.is_active', 1)
                    ->where('ticket_types.price', '>', 0);
            })
            ->update(['payment_mode' => 'paid']);
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn('payment_mode');
        });
    }
};
