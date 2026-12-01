<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropUnique('registrations_event_id_email_unique');
        });
    }

    public function down(): void
    {
        $hasDuplicates = DB::table('registrations')
            ->select('event_id', 'email', DB::raw('COUNT(*) as total'))
            ->groupBy('event_id', 'email')
            ->having('total', '>', 1)
            ->exists();

        // Jika sudah ada email duplikat hasil pembatalan, constraint lama tidak bisa dipulihkan dengan aman.
        if ($hasDuplicates) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table): void {
            $table->unique(['event_id', 'email'], 'registrations_event_id_email_unique');
        });
    }
};
