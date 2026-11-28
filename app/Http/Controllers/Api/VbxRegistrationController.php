<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVbxRegistrationRequest;
use App\Http\Resources\VbxRegistrationResource;
use App\Jobs\SendVbxTicket;
use App\Models\VbxRegistration;
use Illuminate\Support\Facades\DB;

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
     * ADMIN — all registrations.
     */
    public function index()
    {
        return response()->json([
            'success' => true,
            'message' => 'Registrations retrieved successfully.',
            'data' => VbxRegistrationResource::collection(VbxRegistration::query()->latest()->get()),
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
