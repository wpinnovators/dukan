<?php

namespace App\Http\Resources;

use App\Models\CashClosing;
use App\Models\CashClosingDenomination;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CashClosing
 */
class CashClosingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'closing_date' => $this->closing_date->toDateString(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'counts' => $this->whenLoaded('denominations', fn () => $this->denominations
                ->mapWithKeys(fn (CashClosingDenomination $row) => [(string) $row->denomination => $row->count])),
            'coins_amount' => $this->coins_amount,
            'counted_total' => $this->counted_total,
            'opening_float' => $this->opening_float,
            'khata_cash_received' => $this->khata_cash_received,
            'gross_sales' => $this->gross_sales,
            'kept_in_shop' => $this->kept_in_shop,
            'taken_home' => $this->taken_home,
            'note' => $this->note,
            'submitted_by' => $this->whenLoaded('submitter', fn () => $this->submitter ? ['id' => $this->submitter->id, 'name' => $this->submitter->name] : null),
            'finalized_by' => $this->whenLoaded('finalizer', fn () => $this->finalizer ? ['id' => $this->finalizer->id, 'name' => $this->finalizer->name] : null),
            'finalized_at' => $this->finalized_at?->toIso8601String(),
        ];
    }
}
