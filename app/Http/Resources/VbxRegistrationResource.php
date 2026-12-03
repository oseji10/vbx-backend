<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VbxRegistrationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'referenceNumber' => $this->reference_number,
            'fullName' => $this->full_name,
            'email' => $this->email,
            'phoneNumber' => $this->phone_number,
            'gender' => $this->gender,
            'ageRange' => $this->age_range,
            'occupation' => $this->occupation,
            'primaryInterest' => $this->primary_interest,
            'hearAbout' => $this->hear_about,
            'expectations' => $this->expectations,
            'photoConsent' => $this->photo_consent,
            'source' => $this->source ?? 'online',
            'confirmationSentAt' => $this->confirmation_sent_at?->toIso8601String(),
            'checkedInAt' => $this->checked_in_at?->toIso8601String(),
            'createdAt' => $this->created_at?->toIso8601String(),
            'goalCard' => $this->whenLoaded('goalCard', fn () => $this->goalCard?->toApiArray()),
        ];
    }
}
