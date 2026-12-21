<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentRescheduleRequest;
use App\Models\Branch;
use App\Models\CustomerMessageAction;
use App\Services\Appointments\AppointmentAvailabilityService;
use App\Services\WhatsApp\CustomerMessageActions;
use App\Support\CanonicalInvoicePdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerMessageActionController extends Controller
{
    private const HEADERS = ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow'];

    public function __construct(private CustomerMessageActions $actions, private AppointmentAvailabilityService $availability) {}

    public function example()
    {
        return response()->view('communications.action', ['example' => true], 200, self::HEADERS);
    }

    public function show(Request $request, string $token)
    {
        $grant = $this->grant($request, $token);
        $subject = $this->actions->subject($grant);
        abort_unless($subject, 404);

        if (($request->boolean('download') || $request->query('view') === 'document') && in_array($grant->action, ['invoice', 'receipt'], true)) {
            if ($grant->action === 'invoice') {
                $pdf = app(CanonicalInvoicePdf::class);

                return response($pdf->render($subject), 200, self::HEADERS + [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$pdf->filename($subject).'"',
                ]);
            }

            return response(Pdf::loadView('communications.receipt', ['payment' => $subject])->setPaper('a5')->output(), 200, self::HEADERS + [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="payment-receipt-'.$subject->id.'.pdf"',
            ]);
        }

        $date = null;
        $slots = collect();
        if ($grant->action === 'fitting') {
            $request->validate(['date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(30)->toDateString()]]);
            $date = $request->query('date', today()->addDay()->toDateString());
            $slots = $this->availableSlots($subject, $date);
        }

        $recorded = $this->matchingResponses($grant)->latest('responded_at')->first();
        $reschedule = $grant->action === 'fitting' && data_get($recorded?->response, 'request_id')
            ? AppointmentRescheduleRequest::query()->where('appointment_id', $subject->id)->find($recorded->response['request_id'])
            : null;

        return response()->view('communications.action', [
            'grant' => $grant, 'subject' => $subject, 'token' => $token, 'date' => $date, 'slots' => $slots,
            'branch' => Branch::query()->findOrFail($grant->branch_id),
            'recorded' => $recorded,
            'reschedule' => $reschedule,
            'paymentPortal' => match ($grant->action) {
                'pay' => $this->actions->paymentPortal($subject),
                'invoice' => $subject->order ? $this->actions->paymentPortal($subject->order) : null,
                default => null,
            },
        ], 200, self::HEADERS);
    }

    public function respond(Request $request, string $token)
    {
        $grant = $this->grant($request, $token);
        abort_unless(in_array($grant->action, ['fitting', 'collection', 'feedback'], true), 404);

        DB::transaction(function () use ($request, $grant): void {
            $subject = $this->actions->subject($grant, lock: true);
            abort_unless($subject, 404);
            $current = CustomerMessageAction::query()->lockForUpdate()->findOrFail($grant->id);
            abort_if($current->revoked_at || $current->expires_at->isPast(), 404);
            if ($this->matchingResponses($current)->lockForUpdate()->first()) {
                return;
            }

            $response = match ($current->action) {
                'fitting' => $this->fittingResponse($request, $subject, $current),
                'feedback' => $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:1000']]),
                'collection' => ['confirmed' => true],
            };
            $current->update(['response' => $response, 'responded_at' => now()]);
        }, attempts: 3);

        return redirect()->route('message-actions.show', $token)->withHeaders(self::HEADERS);
    }

    private function grant(Request $request, string $token): CustomerMessageAction
    {
        $grant = CustomerMessageAction::query()->where('token_digest', hash('sha256', $token))->firstOrFail();
        if ($request->user()) {
            abort_unless((int) $request->user()->customerProfile?->id === (int) $grant->customer_id, 404);
        }

        return $grant;
    }

    private function matchingResponses(CustomerMessageAction $grant)
    {
        return CustomerMessageAction::query()->where($grant->only([
            'branch_id', 'customer_id', 'action', 'subject_id', 'subject_version',
        ]))->whereNotNull('responded_at');
    }

    private function availableSlots(Appointment $appointment, string $date)
    {
        return $this->availability->slots($appointment->branch_id, $appointment->appointment_type_id, $date, null, $appointment->id)
            ->filter(fn (array $slot) => $slot['available'] && now()->lt($slot['start_at'])
                && ! $appointment->scheduled_start_at->equalTo($slot['start_at']));
    }

    private function fittingResponse(Request $request, Model $subject, CustomerMessageAction $grant): array
    {
        $data = $request->validate([
            'choice' => ['required', 'in:confirm,reschedule'],
            'date' => ['required_if:choice,reschedule', 'nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(30)->toDateString()],
            'slot' => ['required_if:choice,reschedule', 'nullable', 'string', 'max:40'],
        ]);
        if ($data['choice'] === 'confirm') {
            return ['choice' => 'confirm'];
        }

        $slot = $this->availableSlots($subject, $data['date'])->firstWhere('start_at', $data['slot']);
        if (! $slot) {
            throw ValidationException::withMessages(['slot' => __('That time is no longer available.')]);
        }
        $change = AppointmentRescheduleRequest::create([
            'appointment_id' => $subject->id,
            'requested_start_at' => \Illuminate\Support\Carbon::parse($slot['start_at'])->setTimezone(config('app.timezone')),
            'requested_end_at' => \Illuminate\Support\Carbon::parse($slot['end_at'])->setTimezone(config('app.timezone')),
            'status' => 'pending',
            'requested_by_type' => 'customer',
            'requested_by_id' => $grant->customer_id,
        ]);

        return ['choice' => 'reschedule', 'request_id' => $change->id, 'start_at' => $slot['start_at']];
    }
}
