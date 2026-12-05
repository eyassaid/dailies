<?php

namespace App\Http\Resources\Bill;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'amount' => $this->amount,
            'paid_on' => $this->paid_on?->toDateString(),
            'expires_on' => $this->expires_on?->toDateString(),
            'notes' => $this->notes,
            'image_size' => $this->image_size,
            'image_version' => $this->updated_at?->timestamp, // lets the client cache-bust a replaced image
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
