<?php

namespace App\Http\Resources\Task;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $carriedOver = $this->completed_at === null && $this->due_date->gt($this->first_due_date);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'due_date' => $this->due_date->toDateString(),
            // Set when an unfinished task was moved forward automatically
            'carried_over_from' => $carriedOver ? $this->first_due_date->toDateString() : null,
            'completed' => $this->completed_at !== null,
            'completed_at' => $this->completed_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
