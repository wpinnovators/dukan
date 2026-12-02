<?php

namespace App\Http\Resources;

use App\Models\KhataAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Expects the account to be loaded with withBalance().
 *
 * @mixin KhataAccount
 */
class KhataAccountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $today = now();
        $balance = round((float) ($this->balance ?? $this->outstandingBalance()), 2);
        $limit = (float) $this->monthly_limit;

        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'avatar_url' => $this->publicImageUrl('avatar'),
            'cnic_front_url' => $this->cnicUrl($request, 'front'),
            'cnic_back_url' => $this->cnicUrl($request, 'back'),
            'address' => $this->address,
            'monthly_limit' => $this->monthly_limit,
            'payment_day' => $this->payment_day,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'balance' => $balance,
            'is_over_limit' => $limit > 0 && $balance > $limit,
            'next_due_date' => $this->nextDueDate($today)->toDateString(),
            'last_payment_date' => $this->last_payment_date,
            'is_overdue' => $this->balance !== null && $this->isOverdue($today),
        ];
    }

    /**
     * CNIC images are private: link to the authorized route (API or admin panel), versioned for caching.
     */
    private function cnicUrl(Request $request, string $side): ?string
    {
        if (! $this->getAttribute("cnic_{$side}_path")) {
            return null;
        }

        $parameters = ['khata_account' => $this->id, 'side' => $side, 'v' => $this->updated_at?->timestamp];

        return $request->is('api/*')
            ? route('api.v1.khata.cnic', $parameters)
            : route('admin.khata.cnic', $parameters);
    }
}
