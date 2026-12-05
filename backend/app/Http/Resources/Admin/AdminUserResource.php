<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A user as the admin sees them: access status and storage usage. */
class AdminUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_admin' => $this->is_admin,
            'bills_approved' => $this->hasBillAccess(),
            'bills_approved_at' => $this->bills_approved_at?->toISOString(),
            'storage_quota' => $this->storage_quota,
            'storage_used' => (int) ($this->storage_used ?? 0),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
