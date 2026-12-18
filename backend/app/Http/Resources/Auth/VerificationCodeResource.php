<?php

namespace App\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A code has been emailed. For an admin login it also carries the challenge to send back with the code.
 *
 * @property array{challenge?: string, expires_in: int, resend_in: int} $resource
 */
class VerificationCodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'two_factor_required' => true,
            'challenge' => $this->when(isset($this->resource['challenge']), fn () => $this->resource['challenge']),
            'expires_in' => $this->resource['expires_in'],
            'resend_in' => $this->resource['resend_in'],
        ];
    }
}
