<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_logs', function (Blueprint $table): void {
            $table->string('dispatch_key')->nullable()->after('id');
        });

        DB::table('email_logs')->orderBy('id')->chunkById(100, function ($logs): void {
            foreach ($logs as $log) {
                DB::table('email_logs')->where('id', $log->id)->update([
                    'dispatch_key' => 'legacy-email-log-'.$log->id,
                ]);
            }
        });

        Schema::table('email_logs', function (Blueprint $table): void {
            $table->unique('dispatch_key', 'email_logs_dispatch_key_unique');
        });
    }

    public function down(): void
    {
        Schema::table('email_logs', function (Blueprint $table): void {
            $table->dropUnique('email_logs_dispatch_key_unique');
            $table->dropColumn('dispatch_key');
        });
    }
};
