<<<<<<< HEAD
<?php

namespace App\Http\Requests\Api\V1\Dashboard;

use App\Enum\SiteStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSiteStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(SiteStatusEnum::class)],
        ];
    }
}
=======
<?php

namespace App\Http\Requests\Api\V1\Dashboard;

use App\Enum\SiteStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSiteStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(SiteStatusEnum::class)],
        ];
    }
}
>>>>>>> 3b3a2e919529b8b2c610c7206d226b7267756d25
