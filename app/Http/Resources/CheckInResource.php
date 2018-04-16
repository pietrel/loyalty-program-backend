<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CheckInResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'location_code' => $this->location_code,
            'checked_in_at' => $this->checked_in_at ? $this->checked_in_at->toIso8601String() : null,
        ];
    }
}
