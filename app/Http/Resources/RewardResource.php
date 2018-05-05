<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RewardResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'points_cost' => (int) $this->points_cost,
            'stock_quantity' => (int) $this->stock_quantity,
            'valid_until' => $this->valid_until ? $this->valid_until->toIso8601String() : null,
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at ? $this->created_at->toIso8601String() : null,
        ];
    }
}
