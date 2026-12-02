<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VbxGoalCard extends Model
{
    public const QUARTERS = ['Q1', 'Q2', 'Q3', 'Q4'];

    protected $fillable = [
        'vbx_registration_id',
        'word_for_year',
        'goal_1',
        'goal_2',
        'goal_3',
        'quarterly_checkins',
        'consent',
        'signature',
        'signed_on',
    ];

    protected $casts = [
        'quarterly_checkins' => 'array',
        'consent' => 'boolean',
        'signed_on' => 'date',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(VbxRegistration::class, 'vbx_registration_id');
    }

    /** Always returns all four quarters, filled with defaults where empty. */
    public function normalisedCheckins(): array
    {
        $saved = $this->quarterly_checkins ?? [];

        return collect(self::QUARTERS)->mapWithKeys(fn ($q) => [$q => [
            'onTrack' => array_values(array_map('intval', $saved[$q]['onTrack'] ?? [])),
            'note' => (string) ($saved[$q]['note'] ?? ''),
        ]])->all();
    }

    public function toApiArray(): array
    {
        return [
            'wordForYear' => $this->word_for_year,
            'goals' => [$this->goal_1, $this->goal_2, $this->goal_3],
            'quarterlyCheckins' => $this->normalisedCheckins(),
            'consent' => $this->consent,
            'signature' => $this->signature,
            'signedOn' => $this->signed_on?->toDateString(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
