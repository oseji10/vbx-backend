<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VbxRegistration;
use Illuminate\Support\Facades\DB;

class VbxDashboardController extends Controller
{
    public function index()
    {
        $total = VbxRegistration::count();

        return response()->json([
            'data' => [
                'totalRegistrations' => $total,
                'capacity' => VbxRegistration::capacity(),
                'seatsLeft' => VbxRegistration::seatsLeft(),
                'checkedIn' => VbxRegistration::whereNotNull('checked_in_at')->count(),
                'walkIns' => VbxRegistration::where('source', 'walk_in')->count(),
                'registrationOpen' => VbxRegistration::seatsLeft() > 0 && ! VbxRegistration::deadlinePassed(),
                'closesAt' => config('vbx.registration_closes_at'),
                'genderBreakdown' => $this->breakdown('gender', VbxRegistration::GENDERS),
                'ageRangeBreakdown' => $this->breakdown('age_range', VbxRegistration::AGE_RANGES),
                'occupationBreakdown' => $this->breakdown('occupation', VbxRegistration::OCCUPATIONS),
                'primaryInterestBreakdown' => $this->breakdown('primary_interest', VbxRegistration::PRIMARY_INTERESTS),
                'hearAboutBreakdown' => $this->breakdown('hear_about', VbxRegistration::HEAR_ABOUT),
                'photoConsentBreakdown' => $this->breakdown('photo_consent', VbxRegistration::PHOTO_CONSENT),
                'dailyRegistrations' => $this->daily(),
                'recentRegistrations' => VbxRegistration::query()->latest()->limit(8)->get()
                    ->map(fn ($r) => [
                        'referenceNumber' => $r->reference_number,
                        'fullName' => $r->full_name,
                        'email' => $r->email,
                        'primaryInterest' => $r->primary_interest,
                        'createdAt' => $r->created_at->format('d M Y, h:ia'),
                    ])->all(),
            ],
        ]);
    }

    /** { label, count } for every option, including zero counts. */
    private function breakdown(string $column, array $labels): array
    {
        $counts = VbxRegistration::query()
            ->select($column, DB::raw('count(*) as aggregate_count'))
            ->groupBy($column)
            ->pluck('aggregate_count', $column);

        return collect($labels)
            ->map(fn ($label) => ['label' => $label, 'count' => (int) ($counts[$label] ?? 0)])
            ->values()
            ->all();
    }

    /** Registrations per day, oldest first. */
    private function daily(): array
    {
        return VbxRegistration::query()
            ->selectRaw('DATE(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->map(fn ($row) => ['date' => (string) $row->day, 'count' => (int) $row->total])
            ->all();
    }
}
