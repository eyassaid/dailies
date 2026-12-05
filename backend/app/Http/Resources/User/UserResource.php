<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_admin' => $this->is_admin,
            'bills_approved' => $this->hasBillAccess(),
            'storage_quota' => $this->storage_quota,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
