<?php

namespace App\Http\Controllers;

use App\Models\PredictionHistory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

/**
 * Driver page "Parking Slot Prediction": POST /ai/predict
 *
 * Asks the same AI service the reservation form uses (services.ai.url + /predict, sending a slot and
 * a timestamp, answered with predicted_status and confidence) and saves the answer in `prediction_history`.
 */
class PredictionController extends Controller
{
    public function predict(Request $request): JsonResponse
    {
        abort_unless($request->session()->get('user_role') === 'driver', 403, 'This action is not available for your role.');

        $data = $request->validate([
            'slot_code' => ['required', Rule::in(['A-01', 'A-02', 'A-03'])],   // same slots as the reservation form
            'date'      => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        // The page only asks for a date, so the chosen date is combined with the current time of day.
        $target = Carbon::createFromFormat('Y-m-d H:i:s', $data['date'] . ' ' . now()->format('H:i:s'));

        try {
            $response = Http::timeout(5)->acceptJson()->post(
                config('services.ai.url') . '/predict',
                [
                    'slot'         => $data['slot_code'],
                    'submitted_at' => $target->toIso8601String(),
                ]
            );
        } catch (ConnectionException $e) {
            abort(503, 'The AI service could not be reached. Make sure it is running.');
        }

        abort_if($response->failed(), 502, 'The AI service returned an error.');

        $ai = $response->json();
        abort_if(! isset($ai['predicted_status'], $ai['confidence']), 502, 'The AI service returned an answer this page does not understand.');

        $row = PredictionHistory::create([
            'slot'        => $data['slot_code'],
            'target_time' => $target,
            'result'      => (string) $ai['predicted_status'],
            'confidence'  => (string) $ai['confidence'],
        ]);

        return response()->json($row->toRow(), 201);
    }
}
