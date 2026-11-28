<<<<<<< HEAD
<?php

namespace App\Http\Resources\Api\Auth;

use Illuminate\Http\Request;

class AdminResource extends UserResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data =  parent::toArray($request);
        $data['role'] = $this->getRoleNames();
        $data['status'] = $this->status;
        return $data;
    }
}
=======
<?php

namespace App\Http\Resources\Api\Auth;

use Illuminate\Http\Request;

class AdminResource extends UserResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data =  parent::toArray($request);
        $data['role'] = $this->getRoleNames();
        $data['status'] = $this->status;
        return $data;
    }
}
>>>>>>> 3b3a2e919529b8b2c610c7206d226b7267756d25
