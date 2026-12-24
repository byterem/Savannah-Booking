<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class ReportsController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        $this->authorizeOwner($request);

        try {
            [$from, $to] = $this->resolveRange($request);

            return view('owner.reports', [
                'active' => 'reports',
                'report' => $reports->build($from, $to, $request->user()->restaurant_id),
                'presets' => $this->presets(),
            ]);
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner reports page failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not load the report. Please try again.');
        }
    }

    public function print(Request $request, ReportService $reports)
    {
        $this->authorizeOwner($request);

        try {
            [$from, $to] = $this->resolveRange($request);

            return response()
                ->view('owner.reports-print', [
                    'report' => $reports->build($from, $to, $request->user()->restaurant_id),
                ])
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner print report failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not print the report. Please try again.');
        }
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeOwner($request);

        try {
            [$from, $to] = $this->resolveRange($request);
            $includePersonal = $request->boolean('include_personal');

            Log::info('Bookings CSV exported', [
                'user_id' => $request->user()->id,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'include_personal' => $includePersonal,
            ]);

            $filename = sprintf('savannah-bookings-%s-to-%s.csv', $from->toDateString(), $to->toDateString());

            $start = $from->copy()->timezone(ReportService::TIMEZONE)->startOfDay()->toDateTimeString();
            $end = $to->copy()->timezone(ReportService::TIMEZONE)->endOfDay()->toDateTimeString();

            return response()->streamDownload(function () use ($start, $end, $includePersonal) {
                $out = fopen('php://output', 'w');

                $headers = [
                    'Date',
                    'Time',
                    'Party size',
                    'Status',
                    'Source',
                    'Deposit status',
                    'Tables',
                    'Created date',
                ];

                if ($includePersonal) {
                    $headers[] = 'Guest name';
                    $headers[] = 'Phone';
                }

                fputcsv($out, $headers);

                $columns = [
                    'id',
                    'starts_at',
                    'created_at',
                    'party_size',
                    'status',
                    'source',
                    'deposit_required',
                    'deposit_paid',
                ];

                if ($includePersonal) {
                    $columns[] = 'name';
                    $columns[] = 'phone';
                }

                Booking::query()
                    ->select($columns)
                    ->with(['tables:id,name'])
                    ->whereBetween('starts_at', [$start, $end])
                    ->orderBy('starts_at')
                    ->orderBy('id')
                    ->chunk(200, function ($bookings) use ($out, $includePersonal) {
                        foreach ($bookings as $booking) {
                            $startsAt = $booking->starts_at->copy()->timezone(ReportService::TIMEZONE);
                            $createdAt = $booking->created_at->copy()->timezone(ReportService::TIMEZONE);

                            $depositStatus = ! $booking->deposit_required
                                ? 'Not required'
                                : ($booking->deposit_paid ? 'Paid' : 'Due');

                            $row = [
                                ReportService::sanitizeCsvCell($startsAt->toDateString()),
                                ReportService::sanitizeCsvCell($startsAt->format('H:i')),
                                ReportService::sanitizeCsvCell($booking->party_size),
                                ReportService::sanitizeCsvCell($booking->status),
                                ReportService::sanitizeCsvCell($booking->sourceLabel()),
                                ReportService::sanitizeCsvCell($depositStatus),
                                ReportService::sanitizeCsvCell($booking->tables->pluck('name')->implode(' + ')),
                                ReportService::sanitizeCsvCell($createdAt->toDateString()),
                            ];

                            if ($includePersonal) {
                                $row[] = ReportService::sanitizeCsvCell($booking->name);
                                $row[] = ReportService::sanitizeCsvCell($booking->phone);
                            }

                            fputcsv($out, $row);
                        }
                    });

                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store',
            ]);
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner export report failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not export the report. Please try again.');
        }
    }

    private function authorizeOwner(Request $request): void
    {
        if (! $request->user()->isOwner()) {
            abort(403);
        }
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveRange(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $today = Carbon::now(ReportService::TIMEZONE)->startOfDay();

        $to = isset($data['to'])
            ? Carbon::createFromFormat('Y-m-d', $data['to'], ReportService::TIMEZONE)->startOfDay()
            : $today->copy();

        $from = isset($data['from'])
            ? Carbon::createFromFormat('Y-m-d', $data['from'], ReportService::TIMEZONE)->startOfDay()
            : $to->copy()->subDays(29);

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    /**
     * @return array<int, array{label: string, from: string, to: string}>
     */
    private function presets(): array
    {
        $today = Carbon::now(ReportService::TIMEZONE)->startOfDay();
        $lastMonth = $today->copy()->subMonthNoOverflow();

        return [
            [
                'label' => 'Last 30 days',
                'from' => $today->copy()->subDays(29)->toDateString(),
                'to' => $today->toDateString(),
            ],
            [
                'label' => 'This week',
                'from' => $today->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
                'to' => $today->toDateString(),
            ],
            [
                'label' => 'This month',
                'from' => $today->copy()->startOfMonth()->toDateString(),
                'to' => $today->toDateString(),
            ],
            [
                'label' => 'Last month',
                'from' => $lastMonth->copy()->startOfMonth()->toDateString(),
                'to' => $lastMonth->copy()->endOfMonth()->toDateString(),
            ],
        ];
    }
}
