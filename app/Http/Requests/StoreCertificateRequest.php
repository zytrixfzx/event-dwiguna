<?php

namespace App\Http\Requests;

use App\Actions\IssueCertificate;
use App\Enums\RegistrationStatus;
use App\Models\Certificate;
use App\Models\Registration;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreCertificateRequest extends FormRequest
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
            'registration_id' => [
                'required',
                'integer',
                Rule::exists('registrations', 'id')->where(
                    fn ($query) => $query
                        ->where('status', '!=', RegistrationStatus::Cancelled->value)
                        ->whereNull('cancelled_at'),
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'registration_id.required' => 'Peserta wajib dipilih.',
            'registration_id.exists' => 'Peserta tidak ditemukan atau pendaftarannya sudah dibatalkan.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('registration_id')) {
                    return;
                }

                /** @var Registration $registration */
                $registration = Registration::query()->findOrFail($this->integer('registration_id'));

                if (Certificate::query()->where('registration_id', $registration->getKey())->exists()) {
                    $validator->errors()->add('registration_id', 'Sertifikat untuk peserta ini sudah ada.');

                    return;
                }

                $error = IssueCertificate::eligibilityError($registration);

                if ($error !== null) {
                    $validator->errors()->add('registration_id', $error);
                }
            },
        ];
    }
}
