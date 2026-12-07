<?php

namespace App\Http\Resources\Summary;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wraps the array built by SummaryService.
 */
class SummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tasks = $this->resource['tasks'];
        $goals = $this->resource['goals'];

        return [
            'range' => $this->resource['range'],
            'tasks' => [
                'completed' => $tasks['completed'],
                'per_day_average' => $tasks['per_day_average'],
                'best_day' => $tasks['best_day'],
                'open_today' => $tasks['open_today'],
                'open_upcoming' => $tasks['open_upcoming'],
                'carried_over' => $tasks['carried_over'],
                'daily' => $tasks['daily'],
            ],
            'goals' => [
                'goals' => $goals['goals'],
                'accomplished' => $goals['accomplished'],
                'evaluated' => $goals['evaluated'],
                'hit_rate' => $goals['hit_rate'],
                'best_streak' => $goals['best_streak'],
                'by_frequency' => $goals['by_frequency'],
                'daily_met' => $goals['daily_met'],
                'items' => array_map(fn (array $goal) => [
                    'id' => $goal['id'],
                    'title' => $goal['title'],
                    'frequency' => $goal['frequency'],
                    'unit' => $goal['unit'],
                    'min_target' => $goal['min_target'],
                    'max_target' => $goal['max_target'],
                    'accomplished' => $goal['accomplished'],
                    'evaluated' => $goal['evaluated'],
                    'hit_rate' => $goal['hit_rate'],
                    'streak' => $goal['streak'],
                    'current_value' => $goal['current_value'],
                    'current_accomplished' => $goal['current_accomplished'],
                ], $goals['items']),
            ],
        ];
    }
}
