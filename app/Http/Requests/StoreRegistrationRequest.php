<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\Registration;
use App\Support\RegistrationIdentity;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

final class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-()\s]+$/'],
            'agree' => ['required', 'accepted'],
            'ticket_type_id' => ['exclude'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka dan tanda baca yang umum.',
            'agree.required' => 'Anda harus menyetujui ketentuan pendaftaran.',
            'agree.accepted' => 'Anda harus menyetujui ketentuan pendaftaran.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Event $event */
                $event = $this->route('event');

                if (! $validator->errors()->hasAny(['email', 'phone'])) {
                    $email = RegistrationIdentity::normalizeEmail((string) $this->input('email'));
                    $phone = RegistrationIdentity::normalizePhone((string) $this->input('phone'));

                    if (Registration::query()
                        ->where('event_id', $event->getKey())
                        ->where(fn ($query) => $query
                            ->where('email_normalized', $email)
                            ->orWhere('phone_normalized', $phone))
                        ->exists()) {
                        $validator->errors()->add('email', 'Email atau nomor telepon ini sudah terdaftar pada event yang sama.');
                    }
                }

            },
        ];
    }
}
