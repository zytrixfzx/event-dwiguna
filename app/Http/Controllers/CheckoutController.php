<?php

namespace App\Http\Controllers;

use App\Actions\ExpireDemoPayment;
use App\Actions\RetryDemoPayment;
use App\Actions\SimulateDemoPayment;
use App\Enums\PaymentFailureReason;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\SimulatePaymentRequest;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class CheckoutController extends Controller
{
    public function show(Payment $payment, ExpireDemoPayment $expireDemoPayment): View|RedirectResponse
    {
        $this->authorizeSession($payment);

        if ($payment->status === PaymentStatus::Pending && $payment->isExpired()) {
            $expireDemoPayment->handle($payment);
            $payment->refresh();
        }

        if ($payment->status === PaymentStatus::Paid) {
            $this->rememberRegistration($payment);

            return redirect()->route('registration.success');
        }

        $payment->loadMissing(['registration', 'event', 'ticketType']);

        return view('public.checkout.show', [
            'payment' => $payment,
            'event' => $payment->event,
            'registration' => $payment->registration,
            'methods' => PaymentMethod::options(),
            'failureReasons' => PaymentFailureReason::options(),
            'canRetry' => in_array($payment->status, [PaymentStatus::Failed, PaymentStatus::Expired], true),
        ]);
    }

    public function simulate(
        SimulatePaymentRequest $request,
        Payment $payment,
        SimulateDemoPayment $action,
    ): RedirectResponse {
        $validated = $request->validated();
        $outcome = (string) $validated['outcome'];

        $result = $action->handle(
            $payment,
            PaymentMethod::from((string) $validated['method']),
            $outcome === 'success',
            $outcome === 'failure' && filled($validated['failure_reason'] ?? null)
                ? PaymentFailureReason::from((string) $validated['failure_reason'])
                : null,
        );

        return $this->responseFor($result);
    }

    public function retry(Payment $payment, RetryDemoPayment $action): RedirectResponse
    {
        $this->authorizeSession($payment);

        return $this->responseFor($action->handle($payment));
    }

    private function authorizeSession(Payment $payment): void
    {
        abort_unless((int) session('registration_success_id') === (int) $payment->registration_id, 404);
    }

    private function rememberRegistration(Payment $payment): void
    {
        $payment->loadMissing('registration');

        session()->put([
            'registration_success_id' => $payment->registration_id,
            'registration_success_email' => $payment->registration->email,
        ]);
    }

    private function responseFor(Payment $payment): RedirectResponse
    {
        $this->rememberRegistration($payment);

        if ($payment->status === PaymentStatus::Paid) {
            return redirect()->route('registration.success')
                ->with('success', 'Pembayaran simulasi berhasil. Tiket digital Anda sudah tersedia.');
        }

        if ($payment->status === PaymentStatus::Pending) {
            return redirect()->route('checkout.show', $payment)
                ->with('success', 'Percobaan simulasi baru dibuat. Silakan konfirmasi.');
        }

        $message = $payment->status === PaymentStatus::Expired
            ? 'Waktu checkout simulasi sudah habis. Silakan buat percobaan baru.'
            : 'Simulasi pembayaran gagal: '.($payment->failureReasonLabel() ?? 'coba lagi dengan metode lain.');

        return back()->with('error', $message);
    }
}
