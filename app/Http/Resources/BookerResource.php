<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ResolvesNestedResources;
use App\Models\Booker;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booker
 */
class BookerResource extends JsonResource
{
    use ResolvesNestedResources;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $days = collect($this->visit_days)->map(fn ($day) => (int) $day)->sort()->values();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'avatar_url' => $this->publicImageUrl('avatar'),
            'company' => $this->company,
            'visit_days' => $days,
            'visit_day_names' => $days->map(fn (int $day) => Carbon::create()->startOfWeek(Carbon::SUNDAY)->addDays($day)->englishDayOfWeek),
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'brands' => $this->nested('brands', BrandResource::class, $request),
        ];
    }
}
