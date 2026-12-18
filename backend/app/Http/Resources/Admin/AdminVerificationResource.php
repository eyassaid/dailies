<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Whether the admin Users page is unlocked for the current session, and until when.
 *
 * @property array{unlocked: bool, unlocked_until: ?string} $resource
 */
class AdminVerificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'unlocked' => $this->resource['unlocked'],
            'unlocked_until' => $this->resource['unlocked_until'],
        ];
    }
}
