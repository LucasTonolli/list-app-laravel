<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class CustomListResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $properties =  [
            'uuid' => $this->uuid,
            'title' => $this->title,
            'role' => $this->whenPivotLoaded('custom_list_user', fn () => $this->pivot->role),
            'items_count' => $this->whenCounted('items'),
            'shared_with_count' => $this->whenCounted('shared_with'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'items' => $this->whenLoaded('items', function () {
                return ListItemResource::collection($this->items);
            }),
        ];

        return $properties;
    }
}
