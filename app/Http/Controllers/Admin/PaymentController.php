<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Event;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $method = (string) $request->query('method', '');
        $eventId = (int) $request->query('event_id', 0);

        $payments = Payment::query()
            ->with(['registration', 'event', 'ticketType'])
            ->when($query !== '', function ($builder) use ($query): void {
                $builder->where(function ($nested) use ($query): void {
                    $nested->where('code', 'like', '%'.$query.'%')
                        ->orWhereHas('registration', function ($registration) use ($query): void {
                            $registration->where('name', 'like', '%'.$query.'%')
                                ->orWhere('email', 'like', '%'.$query.'%');
                        });
                });
            })
            ->when($status !== '', fn ($builder) => $builder->where('status', $status))
            ->when($method !== '', fn ($builder) => $builder->where('method', $method))
            ->when($eventId > 0, fn ($builder) => $builder->where('event_id', $eventId))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'statuses' => PaymentStatus::options(),
            'methods' => PaymentMethod::options(),
            'events' => Event::query()->orderBy('title')->get(['id', 'title']),
            'filters' => [
                'q' => $query,
                'status' => $status,
                'method' => $method,
                'event_id' => $eventId,
            ],
        ]);
    }

    public function show(Payment $payment): View
    {
        return view('admin.payments.show', [
            'payment' => $payment->loadMissing(['registration', 'event', 'ticketType', 'registration.ticket']),
        ]);
    }
}
