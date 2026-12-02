<?php

namespace App\Http\Resources;

use App\Models\KhataEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KhataEntry
 */
class KhataEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'khata_account_id' => $this->khata_account_id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'amount' => $this->amount,
            'signed_amount' => $this->signedAmount(),
            'payment_method' => $this->payment_method?->value,
            'note' => $this->note,
            'entry_date' => $this->entry_date->toDateString(),
            'user' => $this->whenLoaded('user', fn () => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null),
        ];
    }
}
