<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VbxGoalCard;
use App\Models\VbxRegistration;

/**
 * ADMIN — every attendee's "My 2027 Goal Card", plus who hasn't filled one in yet
 * (for follow-up) and quarterly check-in progress.
 */
class VbxGoalCardController extends Controller
{
    public function index()
    {
        $cards = VbxGoalCard::query()
            ->with('registration')
            ->whereHas('registration')
            ->latest('updated_at')
            ->get();

        $submitted = $cards->map(function (VbxGoalCard $card) {
            $r = $card->registration;

            return [
                'id' => $card->id,
                'registrationId' => $r->id,
                'referenceNumber' => $r->reference_number,
                'fullName' => $r->full_name,
                'email' => $r->email,
                'phoneNumber' => $r->phone_number,
                'checkedIn' => (bool) $r->checked_in_at,
                'source' => $r->source ?? 'online',
                'goalsCount' => collect([$card->goal_1, $card->goal_2, $card->goal_3])->filter(fn ($g) => filled($g))->count(),
                'createdAt' => $card->created_at?->toIso8601String(),
            ] + $card->toApiArray();
        })->values();

        $pending = VbxRegistration::query()
            ->whereDoesntHave('goalCard')
            ->orderBy('full_name')
            ->get()
            ->map(fn (VbxRegistration $r) => [
                'registrationId' => $r->id,
                'referenceNumber' => $r->reference_number,
                'fullName' => $r->full_name,
                'email' => $r->email,
                'phoneNumber' => $r->phone_number,
                'checkedIn' => (bool) $r->checked_in_at,
                'source' => $r->source ?? 'online',
            ])->values();

        // How many cards have any activity in each quarter (a tick or a note).
        $quarters = collect(VbxGoalCard::QUARTERS)->mapWithKeys(function ($q) use ($cards) {
            $active = $cards->filter(function (VbxGoalCard $c) use ($q) {
                $entry = $c->normalisedCheckins()[$q];

                return count($entry['onTrack']) > 0 || filled($entry['note']);
            });

            return [$q => [
                'updated' => $active->count(),
                'goalsOnTrack' => $active->sum(fn (VbxGoalCard $c) => count($c->normalisedCheckins()[$q]['onTrack'])),
            ]];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => [
                    'registrations' => VbxRegistration::count(),
                    'submitted' => $cards->count(),
                    'withConsent' => $cards->where('consent', true)->count(),
                    'pending' => $pending->count(),
                    'quarters' => $quarters,
                ],
                'goalCards' => $submitted,
                'pending' => $pending,
            ],
        ]);
    }
}
