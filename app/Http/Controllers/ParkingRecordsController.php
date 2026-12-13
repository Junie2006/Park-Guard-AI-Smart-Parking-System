<?php

namespace App\Http\Controllers;

use App\Models\PredictionHistory;
use App\Models\Reservation;
use App\Models\SlotHistory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class ParkingRecordsController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->session()->get('user_role');

        if (! in_array($role, ['guard', 'driver'], true)) {
            return redirect()->route('login');
        }

        $response = $role === 'guard'
            ? response()->view('indexGuard', [
                // both tables are read from MySQL here and drawn by public/js/sps.js
                'history'      => $this->historyRows(),
                'reservations' => $this->reservationRows(),
            ])
            : response()->view('indexDriver', [
                // latest rows of prediction_history, drawn by the Prediction History table
                'predictions' => $this->predictionRows(),
            ]);

        // No-cache so the Back button can't show the dashboard after logout.
        return $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    // ------------------------------------------------------------------
    // Slot status history (guard)
    // ------------------------------------------------------------------

    public function history(): JsonResponse
    {
        $this->requireRole('guard');

        return response()->json($this->historyRows());
    }

    public function storeHistory(Request $request): JsonResponse
    {
        $this->requireRole('guard');

        $data = $request->validate([
            'date'                  => ['required', 'string', 'max:45'],      // e.g. "Dec 12, 2026" (column is varchar)
            'time'                  => ['required', 'date_format:H:i'],
            'changes'               => ['required', 'array', 'min:1', 'max:50'],
            'changes.*.slot_code'   => ['required', 'string', 'max:45'],
            'changes.*.status'      => ['required', Rule::in(SlotHistory::STATUSES)],
        ]);

        $saved = 0;
        foreach ($data['changes'] as $change) {
            // Two guard tabs can see the same change; only log it once.
            $last = SlotHistory::where('slot', $change['slot_code'])->orderByDesc('slotID')->value('status');
            if ($last === $change['status']) {
                continue;
            }

            SlotHistory::create([
                'date'   => $data['date'],
                'time'   => $data['time'],
                'slot'   => $change['slot_code'],
                'status' => $change['status'],
            ]);
            $saved++;
        }

        return response()->json(['saved' => $saved], 201);
    }

    // ------------------------------------------------------------------
    // Reservations
    // ------------------------------------------------------------------

    /** Guard: list of all reservations, newest first. */
    public function reservations(): JsonResponse
    {
        $this->requireRole('guard');

        return response()->json($this->reservationRows());
    }

    /** Driver: submit a new reservation (starts as Pending), then ask the AI service about it. */
    public function storeReservation(Request $request): JsonResponse
    {
        $this->requireRole('driver');

        $data = $request->validate([
            'driver_name'      => ['required', 'string', 'max:45'],
            'contact'          => ['required', 'string', 'max:45'],
            'slot_code'        => ['required', Rule::in(['A-01', 'A-02', 'A-03'])],
            'reservation_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'reservation_time' => ['required', 'date_format:H:i'],
        ]);

        // Automatically generate the submission timestamp.
        $submittedAt = now();

        // Create reservation.
        $reservation = new Reservation();

        $reservation->drivername     = $data['driver_name'];
        $reservation->contactinfo    = $data['contact'];
        $reservation->slot           = $data['slot_code'];
        $reservation->date           = $data['reservation_date'];
        $reservation->time           = $data['reservation_time'];
        $reservation->status         = 'Pending';
        $reservation->res_created_at = $submittedAt;

        $reservation->save();

        // Request AI prediction.
        $aiPrediction = null;

        try {
            $response = Http::timeout(5)->post(
                config('services.ai.url') . '/predict',
                [
                    'slot'         => $data['slot_code'],
                    'submitted_at' => $submittedAt->toIso8601String(),
                ]
            );

            if ($response->successful()) {
                $aiPrediction = $response->json();
            }
        } catch (ConnectionException $e) {
            // Reservation remains saved even if AI is unavailable.
        }

        return response()->json([
            'reservation'   => $this->payload($reservation),
            'ai_prediction' => $aiPrediction,
        ], 201);
    }

    /** Guard: Pending -> Confirmed / Cancelled, Confirmed -> Cancelled. */
    public function updateReservationStatus(Request $request, Reservation $reservation): JsonResponse
    {
        $this->requireRole('guard');

        $data = $request->validate([
            'status' => ['required', Rule::in(['Confirmed', 'Cancelled'])],
        ]);

        abort_if($reservation->status === 'Cancelled', 422, 'A cancelled reservation cannot be changed.');

        $reservation->update($data);

        return response()->json($this->payload($reservation));
    }

    // ------------------------------------------------------------------

    private function requireRole(string $role): void
    {
        abort_unless(session('user_role') === $role, 403, 'This action is not available for your role.');
    }

    private function historyRows()
    {
        return SlotHistory::orderByDesc('slotID')->limit(200)->get()->map(fn (SlotHistory $h) => [
            'id'     => $h->slotID,
            'date'   => $h->date,
            'time'   => substr((string) $h->time, 0, 5),
            'slot'   => $h->slot,
            'status' => $h->status,
        ]);
    }

    private function predictionRows()
    {
        return PredictionHistory::orderByDesc('historyid')->limit(10)->get()->map(fn (PredictionHistory $p) => $p->toRow());
    }

    private function reservationRows()
    {
        return Reservation::orderByDesc('resmID')->limit(200)->get()->map(fn (Reservation $r) => $this->payload($r));
    }

    private function payload(Reservation $r): array
    {
        return [
            'id'          => $r->getKey(),
            'ref'         => $r->ref,
            'name'        => $r->drivername,
            'contact'     => $r->contactinfo,
            'slot_code'   => $r->slot,
            'slot_number' => $this->slotNumber((string) $r->slot),
            'date'        => $r->date->format('Y-m-d'),
            'time'        => substr((string) $r->time, 0, 5),
            'status'      => $r->status,
        ];
    }

    /** The ESP32 numbers slots 1, 2, 3...; the table stores the label ("A-01"). Turn it back into the number. */
    private function slotNumber(string $code): string
    {
        return preg_match('/^A-0*(\d+)$/i', $code, $m) ? $m[1] : $code;
    }
}
