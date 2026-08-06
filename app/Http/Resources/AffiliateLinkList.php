<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AffiliateLinkList extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'item' => [
                'name' => $this->item->name,
                'slug' => $this->item->slug,
                'image_full_url' => $this->item->image_full_url,
            ],
            'store' => $this->item->store->name,
            'original_url' => $this->original_url,
            'total_order' => $this->total_order,
            'total_point' => $this->total_point,
            'total_view' => $this->total_view,
            'commission_rate' => $this->commission_rate,
            'expired_at' => $this->expired_at ? $this->expired_at->format('Y-m-d') : null,
            'status' => $this->status,

        ];
    }
}