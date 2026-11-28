<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class VbxRegistration extends Model
{
    use HasFactory;

    // Option lists shared by validation, the dashboard and the frontend form.
    public const GENDERS = ['Female', 'Male'];

    public const AGE_RANGES = ['18-24', '25-30', '31-40', '41-50', 'Above 50'];

    public const OCCUPATIONS = [
        'Student',
        'Employed',
        'Self-employed / Business owner',
        'Job seeker',
        'Other',
    ];

    public const PRIMARY_INTERESTS = [
        'Guided reflection on 2026',
        'Building wealth intentionally',
        'Personal branding for growth',
        'My 2027 plan & vision board',
    ];

    public const HEAR_ABOUT = [
        'WhatsApp',
        'Instagram',
        'Facebook',
        'Friend/Family',
        'Church/Ministry',
        'Flyer/QR code',
        'Other',
    ];

    public const PHOTO_CONSENT = ['Yes', 'No'];

    protected $fillable = [
        'reference_number',
        'full_name',
        'email',
        'phone_number',
        'gender',
        'age_range',
        'occupation',
        'primary_interest',
        'hear_about',
        'expectations',
        'photo_consent',
        'confirmation_sent_at',
        'checked_in_at',
    ];

    protected $casts = [
        'confirmation_sent_at' => 'datetime',
        'checked_in_at' => 'datetime',
    ];

    /**
     * Next sequential reference, e.g. VBX27-0007.
     * Call inside the registration transaction so the row lock holds.
     */
    public static function generateReferenceNumber(): string
    {
        return DB::transaction(function () {
            $last = self::where('reference_number', 'like', 'VBX27-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('reference_number');

            $next = $last ? ((int) substr($last, 6)) + 1 : 1;

            return sprintf('VBX27-%04d', $next);
        });
    }

    public static function capacity(): int
    {
        return (int) config('vbx.capacity');
    }

    public static function seatsLeft(): int
    {
        return max(0, self::capacity() - self::count());
    }

    public static function deadlinePassed(): bool
    {
        $tz = config('vbx.timezone');
        $closesAt = \Carbon\Carbon::parse(config('vbx.registration_closes_at'), $tz);

        return now($tz)->greaterThan($closesAt);
    }
}
