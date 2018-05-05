<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RedemptionResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'voucher_code' => $this->voucher_code,
            'status' => $this->isExpired() ? 'expired' : $this->status,
            'points_spent' => (int) $this->points_spent,
            'reward' => new RewardResource($this->whenLoaded('reward')),
            'expires_at' => $this->expires_at ? $this->expires_at->toIso8601String() : null,
            'used_at' => $this->used_at ? $this->used_at->toIso8601String() : null,
            'created_at' => $this->created_at ? $this->created_at->toIso8601String() : null,
        ];
    }
}
