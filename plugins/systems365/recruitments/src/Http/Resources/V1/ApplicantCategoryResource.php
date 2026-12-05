<?php

namespace Systems365\Recruitment\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;
use Systems365\Security\Http\Resources\V1\UserResource;

class ApplicantCategoryResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'color'      => $this->color,
            'creator_id' => $this->creator_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'creator'    => new UserResource($this->whenLoaded('creator')),
        ];
    }
}
