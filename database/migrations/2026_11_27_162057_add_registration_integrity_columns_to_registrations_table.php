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
            $table->string('email_normalized')->nullable()->after('email');
            $table->string('phone_normalized')->nullable()->after('phone');
        });

        DB::table('registrations')->orderBy('id')->chunkById(100, function ($registrations): void {
            foreach ($registrations as $registration) {
                $email = mb_strtolower(trim((string) $registration->email));
                $digits = preg_replace('/\D+/', '', (string) $registration->phone) ?: '';

                if (str_starts_with($digits, '0')) {
                    $digits = '62'.mb_substr($digits, 1);
                } elseif (str_starts_with($digits, '8')) {
                    $digits = '62'.$digits;
                }

                DB::table('registrations')->where('id', $registration->id)->update([
                    'email_normalized' => $email,
                    'phone_normalized' => $digits,
                ]);
            }
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->unique(['event_id', 'email_normalized'], 'registrations_event_email_normalized_unique');
            $table->unique(['event_id', 'phone_normalized'], 'registrations_event_phone_normalized_unique');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropUnique('registrations_event_email_normalized_unique');
            $table->dropUnique('registrations_event_phone_normalized_unique');
            $table->dropColumn(['email_normalized', 'phone_normalized']);
        });
    }
};
