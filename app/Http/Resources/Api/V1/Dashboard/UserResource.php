<<<<<<< HEAD
<?php

namespace App\Http\Resources\Api\V1\Dashboard;

use App\Http\Resources\Api\RoleResource;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'type'          => $this->type,
            'email'         => $this->email,
            'mobile'        => $this->mobile,
            'is_active'     => $this->is_active,
            "status"        => $this->status,
            'role'          => RoleResource::make($this->roles->first())
        ];
    }
}
=======
<?php

namespace App\Http\Resources\Api\V1\Dashboard;

use App\Http\Resources\Api\RoleResource;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'type'          => $this->type,
            'email'         => $this->email,
            'mobile'        => $this->mobile,
            'is_active'     => $this->is_active,
            "status"        => $this->status,
            'role'          => RoleResource::make($this->roles->first())
        ];
    }
}
>>>>>>> 3b3a2e919529b8b2c610c7206d226b7267756d25
