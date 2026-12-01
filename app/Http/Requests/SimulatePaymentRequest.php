<?php

namespace App\Http\Requests;

use App\Enums\PaymentFailureReason;
use App\Enums\PaymentMethod;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SimulatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $payment = $this->route('payment');

        return $payment instanceof Payment
            && (int) session('registration_success_id') === (int) $payment->registration_id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'outcome' => ['required', Rule::in(['success', 'failure'])],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'failure_reason' => [
                'nullable',
                Rule::requiredIf($this->input('outcome') === 'failure'),
                Rule::enum(PaymentFailureReason::class),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'outcome.required' => 'Pilih hasil simulasi pembayaran.',
            'method.required' => 'Pilih metode pembayaran demo.',
            'failure_reason.required' => 'Pilih alasan kegagalan simulasi.',
        ];
    }
}
