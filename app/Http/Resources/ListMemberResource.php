<?php

namespace App\Http\Resources;

use App\Enums\Roles;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListMemberResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'display_name' => $this->display_name,
            'role' => $this->pivot->role,
            'is_owner' => $this->pivot->role === Roles::Owner,
            'joined_at' => $this->pivot->created_at,
        ];
    }
}
