<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProCoinTransactionsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'transaction_id' => $this->transaction_id,
            'credit' => $this->credit,
            'debit' => $this->debit,
            'balance' => $this->balance,
            'transaction_type' => strtoupper($this->transaction_type),
            'order_id' => $this->payload['order_id'] ?? null,
            'created_at' => $this->created_at,
            'status' => $this->status
        ];
    }
}