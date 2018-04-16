<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TierResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'min_points' => (int) $this->min_points,
            'multiplier' => (float) $this->multiplier,
            'perks' => $this->perks,
        ];
    }
}
