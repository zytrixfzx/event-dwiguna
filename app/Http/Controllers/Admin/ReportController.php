<?php

namespace App\Http\Controllers\Admin;

use App\Exports\CollectionExport;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\Registration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ReportController extends Controller
{
    /**
     * Only columns that may be used to filter registrations by date.
     */
    private const DATE_COLUMNS = ['created_at'];

    public function index(Request $request): View|RedirectResponse
    {
        $filters = $this->filters($request);

        if ($filters instanceof RedirectResponse) {
            return $filters;
        }

        return view('admin.reports.index', [
            'events' => Event::query()->orderBy('starts_at', 'desc')->get(['id', 'title']),
            'filters' => $filters,
            'summary' => [
                'registrations' => Registration::query()->where($filters['dateColumn'], '>=', $filters['from'])
                    ->where($filters['dateColumn'], '<=', $filters['to'])
                    ->when($filters['eventId'] > 0, fn ($builder) => $builder->where('event_id', $filters['eventId']))
                    ->count(),
                'attendances' => Attendance::query()->whereBetween('scanned_at', [$filters['from'], $filters['to']])
                    ->when($filters['eventId'] > 0, fn ($builder) => $builder->where('event_id', $filters['eventId']))
                    ->count(),
                'certificates' => Certificate::query()->whereBetween('issued_at', [$filters['from'], $filters['to']])
                    ->when($filters['eventId'] > 0, fn ($builder) => $builder->where('event_id', $filters['eventId']))
                    ->count(),
            ],
            'registrations' => $this->registrationRows($filters)->take(10)->all(),
        ]);
    }

    public function exportExcel(Request $request): BinaryFileResponse|RedirectResponse
    {
        $filters = $this->filters($request);

        if ($filters instanceof RedirectResponse) {
            return $filters;
        }

        return Excel::download(
            new CollectionExport(
                collect($this->registrationRows($filters)),
                ['Kode', 'Event', 'Nama', 'Email', 'Telepon', 'Institusi', 'Status', 'Tanggal Daftar'],
            ),
            'laporan-pendaftaran-'.now()->format('Y-m-d').'.xlsx',
        );
    }

    public function exportPdf(Request $request): Response|RedirectResponse
    {
        $filters = $this->filters($request);

        if ($filters instanceof RedirectResponse) {
            return $filters;
        }

        $pdf = Pdf::loadView('pdf.report', [
            'rows' => $this->registrationRows($filters),
            'filters' => $filters,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-pendaftaran-'.now()->format('Y-m-d').'.pdf');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array{code: string, event: string, name: string, email: string, phone: string, institution: string|null, status: string, registered_at: string}>
     */
    private function registrationRows(array $filters): Collection
    {
        return Registration::query()
            ->with('event')
            ->where($filters['dateColumn'], '>=', $filters['from'])
            ->where($filters['dateColumn'], '<=', $filters['to'])
            ->when($filters['eventId'] > 0, fn ($builder) => $builder->where('event_id', $filters['eventId']))
            ->latest()
            ->get()
            ->map(fn (Registration $registration): array => [
                'code' => $registration->code,
                'event' => $registration->event->title,
                'name' => $registration->name,
                'email' => $registration->email,
                'phone' => $registration->phone,
                'institution' => $registration->institution,
                'status' => $registration->status->label(),
                'registered_at' => $registration->created_at->translatedFormat('d F Y, H:i'),
            ]);
    }

    /**
     * @return array{from: string, to: string, eventId: int, dateColumn: string}|RedirectResponse
     */
    private function filters(Request $request): array|RedirectResponse
    {
        $validator = Validator::make($request->query(), [
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
            'event_id' => ['sometimes', 'integer', 'min:0'],
            'date_column' => ['sometimes', Rule::in(self::DATE_COLUMNS)],
        ]);

        if ($validator->fails()) {
            return back()->with('error', 'Format filter tidak valid. Gunakan tanggal YYYY-MM-DD.')->withInput();
        }

        $validated = $validator->validated();
        $from = (string) ($validated['from'] ?? now()->subMonth()->toDateString());
        $to = (string) ($validated['to'] ?? now()->toDateString());

        if ($from > $to) {
            return back()->with('error', 'Tanggal "Dari" tidak boleh lebih besar dari tanggal "Sampai".')->withInput();
        }

        $dateColumn = (string) ($validated['date_column'] ?? 'created_at');

        return [
            'from' => $from.' 00:00:00',
            'to' => $to.' 23:59:59',
            'eventId' => (int) ($validated['event_id'] ?? 0),
            'dateColumn' => in_array($dateColumn, self::DATE_COLUMNS, true) ? $dateColumn : 'created_at',
        ];
    }
}
