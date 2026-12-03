<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVbxRegistrationRequest;
use App\Http\Resources\VbxRegistrationResource;
use App\Jobs\SendVbxTicket;
use App\Models\VbxRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VbxRegistrationController extends Controller
{
    /**
     * PUBLIC — seats left / open-closed state for the registration page.
     */
    public function status()
    {
        $seatsLeft = VbxRegistration::seatsLeft();
        $deadlinePassed = VbxRegistration::deadlinePassed();

        return response()->json([
            'success' => true,
            'data' => [
                'isOpen' => $seatsLeft > 0 && ! $deadlinePassed,
                'seatsLeft' => $seatsLeft,
                'capacity' => VbxRegistration::capacity(),
                'deadlinePassed' => $deadlinePassed,
                'closesAt' => config('vbx.registration_closes_at'),
            ],
        ]);
    }

    /**
     * PUBLIC — register for VBX 2027.
     */
    public function store(StoreVbxRegistrationRequest $request)
    {
        if (VbxRegistration::deadlinePassed()) {
            return response()->json([
                'success' => false,
                'message' => 'Registration for VBX 2027 has closed. Thank you for your interest.',
            ], 422);
        }

        $capacity = VbxRegistration::capacity();

        // Lock while we count + insert so two people can't take the last seat at once.
        $registration = DB::transaction(function () use ($request, $capacity) {
            if (VbxRegistration::query()->lockForUpdate()->count() >= $capacity) {
                return null;
            }

            $attributes = $request->toModelAttributes();
            $attributes['reference_number'] = VbxRegistration::generateReferenceNumber();

            return VbxRegistration::create($attributes);
        });

        if (! $registration) {
            return response()->json([
                'success' => false,
                'message' => "All {$capacity} seats for VBX 2027 have been taken. Thank you for your interest.",
            ], 422);
        }

        $this->queueTicket($registration);

        return response()->json([
            'success' => true,
            'message' => 'Registration successful! Your ticket will arrive in your email shortly.',
            'data' => new VbxRegistrationResource($registration),
        ], 201);
    }

    /**
     * ADMIN — register someone at the venue on the day.
     * Same questions as the online form (email optional). Ignores the deadline and the
     * seat limit, and checks them in straight away by default.
     */
    public function storeWalkIn(Request $request)
    {
        $data = $request->validate([
            'fullName' => ['required', 'string', 'max:255'],
            'phoneNumber' => ['required', 'string', 'min:8', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            // Same questions as the online form (email is the only optional one at the venue).
            'gender' => ['required', Rule::in(VbxRegistration::GENDERS)],
            'ageRange' => ['required', Rule::in(VbxRegistration::AGE_RANGES)],
            'occupation' => ['required', Rule::in(VbxRegistration::OCCUPATIONS)],
            'primaryInterest' => ['required', Rule::in(VbxRegistration::PRIMARY_INTERESTS)],
            'hearAbout' => ['required', Rule::in(VbxRegistration::HEAR_ABOUT)],
            'expectations' => ['nullable', 'string', 'max:1000'],
            'photoConsent' => ['required', Rule::in(VbxRegistration::PHOTO_CONSENT)],
            'checkInNow' => ['boolean'],
        ], [
            'fullName.required' => 'Full name is required.',
            'phoneNumber.required' => 'Phone number is required.',
            'phoneNumber.min' => 'Please enter a valid phone number.',
            'gender.required' => 'Please select a gender.',
            'ageRange.required' => 'Please select an age range.',
            'occupation.required' => 'Please select what best describes them.',
            'primaryInterest.required' => 'Please select the session they are most looking forward to.',
            'hearAbout.required' => 'Please select how they heard about VBX 2027.',
            'photoConsent.required' => 'Please record their photo/video consent.',
        ]);

        $email = filled($data['email'] ?? null) ? strtolower(trim($data['email'])) : null;

        if ($email && ($existing = VbxRegistration::where('email', $email)->first())) {
            return response()->json([
                'success' => false,
                'message' => "{$existing->full_name} is already registered with this email ({$existing->reference_number}). Check them in instead.",
                'data' => new VbxRegistrationResource($existing),
            ], 422);
        }

        $registration = DB::transaction(function () use ($data, $email, $request) {
            return VbxRegistration::create([
                'reference_number' => VbxRegistration::generateReferenceNumber(),
                'full_name' => trim($data['fullName']),
                'email' => $email,
                'phone_number' => trim($data['phoneNumber']),
                'gender' => $data['gender'],
                'age_range' => $data['ageRange'],
                'occupation' => $data['occupation'],
                'primary_interest' => $data['primaryInterest'],
                'hear_about' => $data['hearAbout'],
                'expectations' => filled($data['expectations'] ?? null) ? trim($data['expectations']) : null,
                'photo_consent' => $data['photoConsent'],
                'source' => 'walk_in',
                'registered_by' => auth('api')->id(),
                'checked_in_at' => ($data['checkInNow'] ?? true) ? now() : null,
            ]);
        });

        if ($email) {
            $this->queueTicket($registration);
        }

        return response()->json([
            'success' => true,
            'message' => $email
                ? "{$registration->full_name} registered ({$registration->reference_number}). Ticket is being emailed."
                : "{$registration->full_name} registered ({$registration->reference_number}).",
            'data' => new VbxRegistrationResource($registration),
        ], 201);
    }

    /**
     * ADMIN — all registrations.
     */
    public function index()
    {
        return response()->json([
            'success' => true,
            'message' => 'Registrations retrieved successfully.',
            'data' => VbxRegistrationResource::collection(VbxRegistration::query()->with('goalCard')->latest()->get()),
        ]);
    }

    public function resendTicket(VbxRegistration $vbxRegistration)
    {
        $this->queueTicket($vbxRegistration);

        return response()->json([
            'success' => true,
            'message' => 'Ticket queued — it will be emailed in a moment.',
        ]);
    }

    /**
     * ADMIN — check in by scanning the QR code on the ticket (or typing the reference).
     * Never un-checks: scanning twice just reports the earlier check-in time.
     */
    public function scanCheckIn(\Illuminate\Http\Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:255']]);

        $registration = VbxRegistration::findByScannedCode($data['code']);

        if (! $registration) {
            return response()->json([
                'success' => false,
                'status' => 'not_found',
                'message' => 'No VBX 2027 registration matches this code.',
            ], 404);
        }

        if ($registration->checked_in_at) {
            return response()->json([
                'success' => true,
                'status' => 'already_checked_in',
                'message' => 'Already checked in at '.$registration->checked_in_at->timezone(config('vbx.timezone'))->format('g:i a').'.',
                'data' => new VbxRegistrationResource($registration),
            ]);
        }

        $registration->update(['checked_in_at' => now()]);

        return response()->json([
            'success' => true,
            'status' => 'checked_in',
            'message' => 'Welcome! Checked in successfully.',
            'data' => new VbxRegistrationResource($registration),
            'stats' => [
                'checkedIn' => VbxRegistration::whereNotNull('checked_in_at')->count(),
                'total' => VbxRegistration::count(),
            ],
        ]);
    }

    /**
     * ADMIN — mark / unmark attendance on the day.
     */
    public function toggleCheckIn(VbxRegistration $vbxRegistration)
    {
        $vbxRegistration->update([
            'checked_in_at' => $vbxRegistration->checked_in_at ? null : now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $vbxRegistration->checked_in_at ? 'Attendee checked in.' : 'Check-in removed.',
            'data' => new VbxRegistrationResource($vbxRegistration),
        ]);
    }

    public function destroy(VbxRegistration $vbxRegistration)
    {
        $vbxRegistration->delete();

        return response()->json([
            'success' => true,
            'message' => 'Registration deleted. One seat has been freed.',
        ]);
    }

    private function queueTicket(VbxRegistration $registration): void
    {
        // Dispatched after the DB transaction commits so the worker always finds the row.
        SendVbxTicket::dispatch($registration)->afterCommit();
    }
}
