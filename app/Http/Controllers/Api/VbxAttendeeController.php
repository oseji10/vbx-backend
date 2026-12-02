<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VbxGoalCard;
use App\Models\VbxRegistration;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * PUBLIC — the attendee's "My VBX" page.
 *
 * Attendees get in either with the private link in their ticket email (?t=token),
 * or by typing their reference number + email, which returns the same token.
 * Every later call sends it in the X-Attendee-Token header.
 *
 * Errors are 404/422, never 401, so the frontend's admin-login redirect never fires.
 */
class VbxAttendeeController extends Controller
{
    public function access(Request $request)
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email'],
        ]);

        $registration = VbxRegistration::query()
            ->where('reference_number', strtoupper(trim($data['reference'])))
            ->where('email', strtolower(trim($data['email'])))
            ->first();

        if (! $registration) {
            return response()->json([
                'success' => false,
                'message' => 'We could not find a registration with that reference number and email.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => ['token' => $registration->access_token],
        ]);
    }

    public function me(Request $request, TicketService $tickets)
    {
        $registration = $this->attendee($request);

        if (! $registration) {
            return $this->notFound();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'referenceNumber' => $registration->reference_number,
                'fullName' => $registration->full_name,
                'email' => $registration->email,
                'checkedInAt' => $registration->checked_in_at?->toIso8601String(),
                'qrDataUri' => $tickets->qrDataUri($registration->reference_number),
                'goalCard' => $registration->goalCard?->toApiArray(),
            ],
        ]);
    }

    public function saveGoalCard(Request $request)
    {
        $registration = $this->attendee($request);

        if (! $registration) {
            return $this->notFound();
        }

        $data = $request->validate([
            'wordForYear' => ['nullable', 'string', 'max:60'],
            'goals' => ['present', 'array', 'size:3'],
            'goals.*' => ['nullable', 'string', 'max:1000'],
            'quarterlyCheckins' => ['nullable', 'array'],
            'quarterlyCheckins.*.onTrack' => ['nullable', 'array'],
            'quarterlyCheckins.*.onTrack.*' => ['integer', Rule::in([1, 2, 3])],
            'quarterlyCheckins.*.note' => ['nullable', 'string', 'max:500'],
            'consent' => ['required', 'boolean'],
            'signature' => ['nullable', 'string', 'max:255', 'required_if:consent,true'],
        ], [
            'signature.required_if' => 'Please type your name as your signature.',
        ]);

        if (! array_filter($data['goals'], fn ($g) => filled($g))) {
            return response()->json([
                'success' => false,
                'message' => 'Please write at least one goal.',
                'errors' => ['goals' => ['Please write at least one goal.']],
            ], 422);
        }

        $checkins = [];
        foreach (VbxGoalCard::QUARTERS as $q) {
            $checkins[$q] = [
                'onTrack' => array_values(array_unique(array_map('intval', $data['quarterlyCheckins'][$q]['onTrack'] ?? []))),
                'note' => (string) ($data['quarterlyCheckins'][$q]['note'] ?? ''),
            ];
        }

        $card = $registration->goalCard ?? new VbxGoalCard(['vbx_registration_id' => $registration->id]);

        $card->fill([
            'word_for_year' => $data['wordForYear'] ?? null,
            'goal_1' => $data['goals'][0] ?? null,
            'goal_2' => $data['goals'][1] ?? null,
            'goal_3' => $data['goals'][2] ?? null,
            'quarterly_checkins' => $checkins,
            'consent' => (bool) $data['consent'],
            'signature' => $data['signature'] ?? null,
            // Date is stamped the first time they consent and sign.
            'signed_on' => $data['consent'] ? ($card->signed_on ?? now(config('vbx.timezone'))->toDateString()) : null,
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Your goal card has been saved.',
            'data' => $card->fresh()->toApiArray(),
        ]);
    }

    private function attendee(Request $request): ?VbxRegistration
    {
        $token = (string) $request->header('X-Attendee-Token', '');

        if (strlen($token) < 20) {
            return null;
        }

        return VbxRegistration::with('goalCard')->where('access_token', $token)->first();
    }

    private function notFound()
    {
        return response()->json([
            'success' => false,
            'message' => 'Your access link is invalid. Please sign in with your reference number and email.',
        ], 404);
    }
}
