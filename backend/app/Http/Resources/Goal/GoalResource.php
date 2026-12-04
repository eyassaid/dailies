<?php

namespace App\Http\Resources\Goal;

use App\Services\Goal\GoalProgressCalculator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'frequency' => $this->frequency->value,
            'unit' => $this->unit,
            'min_target' => $this->min_target,
            'max_target' => $this->max_target,
            // Progress is relative to the client's date (?date= / body date), defaulting to today
            $this->mergeWhen($this->relationLoaded('entries'), fn () => GoalProgressCalculator::summarize(
                $this->resource,
                GoalProgressCalculator::parseDate($request->input('date')),
            )),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
