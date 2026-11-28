<<<<<<< HEAD
<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Enum\UserTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\ChangePasswordRequest;
use App\Http\Requests\Api\Auth\ForgetPasswordDashboardRequest;
use App\Http\Requests\Api\Auth\LoginDashboardRequest;
use App\Http\Requests\Api\Auth\RegisterAdminRequest;
use App\Http\Requests\Api\Auth\ResetPasswordRequest;
use App\Http\Requests\Api\Auth\SendOTPRequest;
use App\Http\Requests\Api\Auth\VerifyOTPRequest;
use App\Http\Resources\Api\Auth\AdminResource;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\AuthAdminService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

/**
 * @group Dashboard Admin
 * Manage Dashboard Apis
 *
 * @subGroup Auth
 * @subgroupDescription Auth Cycle Apis
 */
class AuthController extends Controller
{
    use ApiResponseTrait;

    private AuthAdminService $authAdminService;
    private string $modelResource = AdminResource::class;
    private array $relations = [];

    public function __construct(AuthAdminService $authAdminService)
    {
        $this->authAdminService = $authAdminService;
    }

    /**
     * Admin Login.
     *
     * an API which Offers a mean to login a Admin
     * @unauthenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function login(LoginDashboardRequest $request): JsonResponse
    {

        
        return $this->respondWithModelData(
            new AdminResource(
                $this->authAdminService->login($request)
            )
        );
    }

    /**
     * Issue a short-lived access token for a user to whom an admin is switching.
     */
    public function loginAs(Request $request, User $user): JsonResponse
    {
        $admin = $request->user('api');
        abort_unless(
            $admin !== null && $admin->roles()
                ->where('guard_name', 'api')
                ->where(function ($query) {
                    $query->where('slug', Role::DEFAULT_ROLE_SUPER_ADMIN)
                        ->orWhere('name->en', Role::DEFAULT_ROLE_SUPER_ADMIN);
                })
                ->exists(),
            403
        );

        $user->access_token = $user->createToken(
            "impersonation:{$admin->id}",
            ['*'],
            now()->addHour()
        )->plainTextToken;

        Log::info('Admin impersonation token issued', [
            'admin_id' => $admin->id,
            'target_user_id' => $user->id,
        ]);

        return $this->respondWithModelData(new AdminResource($user));
    }

   public function register(RegisterAdminRequest $request): JsonResponse
{
    $attributes = $request->validated();

    $role_id = Arr::pull($attributes, 'role_id');

    $attributes['password'] = $attributes['password'];
    $attributes['type'] = UserTypeEnum::EMPLOYEE;
    $attributes["status"] = "PENDING";

    $role = Role::findOrFail($role_id);

    $model = User::create($attributes);

    $model->assignRole($role);

    $model->refresh();
    return $this->respondWithSuccess(
        __('account created successfully') ,[
        "user" => new AdminResource($model)]
    );
}

    /**
     * Send OTP To Mobile Number.
     *
     * an API which Offers a mean to Send OTP To Mobile Number.
     * @unauthenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function sendOTP(SendOTPRequest $request): JsonResponse
    {
        return $this->respondWithArray(
            config('global.return_otp_in_response') ? [
                "verification_code" =>
                $this->authAdminService->sendOTP($request)
            ] : []
        );
    }

    /**
     * Re-Send OTP.
     *
     * an API which Offers a mean to Re-Send OTP.
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function resendOTP(Request $request): JsonResponse
    {
        return $this->respondWithArray(
            config('global.return_otp_in_response') ? [
                "verification_code" =>
                $this->authAdminService->resendOTP($request)
            ] : []
        );
    }

    /**
     * OTP Verification.
     *
     * an API which Offers a mean to verify user otp
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function verifyOTP(VerifyOTPRequest $request): JsonResponse
    {
       return $this->authAdminService->verifyOTP($request);

      
    }

    /**
     * Admin New Password.
     *
     * an API which Offers a mean to set new password for logged out Admins after verification step.
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function resetpassword(ResetPasswordRequest $request): JsonResponse
    {
        return $this->authAdminService->resetPassword($request);
    }

    /**
     * Admin Change Password.
     *
     * an API which Offers a mean to Change password for logged in Admin.
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        return $this->authAdminService->changePassword($request);
    }

    /**
     * Admin Forget Password.
     *
     * an API which Offers a mean to reset Admin password for logged out Admins.
     * @unauthenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function forgetPassword(ForgetPasswordDashboardRequest $request): JsonResponse
    {
       
        return $this->respondWithSuccess(
            __('OTP sent Successfully'),
            ["user" => new AdminResource(
                $this->authAdminService->forgetPassword($request)
            )]
        );
    }

    /**
     * Admin Profile.
     *
     * an API which Offers a mean to login a Admin
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function profile(Request $request): JsonResponse
    {
        return $this->respondWithModelData(
            new AdminResource(
                $this->authAdminService->profile($request)
            )
        );
    }

    /**
     * Admin logout.
     *
     * an API which Offers a mean to logout a Admin
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function logout(Request $request)
    {
        $this->authAdminService->logout($request);
        return $this->respondWithSuccess(
            __('Logged out Successfully')
        );
    }

    /**
     * Admin Delete Account.
     *
     * an API which Offers a mean to delete an Admin account
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function deleteAccount(Request $request)
    {
        return $this->authAdminService->deleteAccount($request);
    }
}
=======
<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Enum\UserTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\ChangePasswordRequest;
use App\Http\Requests\Api\Auth\ForgetPasswordDashboardRequest;
use App\Http\Requests\Api\Auth\LoginDashboardRequest;
use App\Http\Requests\Api\Auth\RegisterAdminRequest;
use App\Http\Requests\Api\Auth\ResetPasswordRequest;
use App\Http\Requests\Api\Auth\SendOTPRequest;
use App\Http\Requests\Api\Auth\VerifyOTPRequest;
use App\Http\Resources\Api\Auth\AdminResource;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\AuthAdminService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

/**
 * @group Dashboard Admin
 * Manage Dashboard Apis
 *
 * @subGroup Auth
 * @subgroupDescription Auth Cycle Apis
 */
class AuthController extends Controller
{
    use ApiResponseTrait;

    private AuthAdminService $authAdminService;
    private string $modelResource = AdminResource::class;
    private array $relations = [];

    public function __construct(AuthAdminService $authAdminService)
    {
        $this->authAdminService = $authAdminService;
    }

    /**
     * Admin Login.
     *
     * an API which Offers a mean to login a Admin
     * @unauthenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function login(LoginDashboardRequest $request): JsonResponse
    {

        
        return $this->respondWithModelData(
            new AdminResource(
                $this->authAdminService->login($request)
            )
        );
    }

    /**
     * Issue a short-lived access token for a user to whom an admin is switching.
     */
    public function loginAs(Request $request, User $user): JsonResponse
    {
        $admin = $request->user('api');
        abort_unless(
            $admin !== null && $admin->roles()
                ->where('guard_name', 'api')
                ->where(function ($query) {
                    $query->where('slug', Role::DEFAULT_ROLE_SUPER_ADMIN)
                        ->orWhere('name->en', Role::DEFAULT_ROLE_SUPER_ADMIN);
                })
                ->exists(),
            403
        );

        $user->access_token = $user->createToken(
            "impersonation:{$admin->id}",
            ['*'],
            now()->addHour()
        )->plainTextToken;

        Log::info('Admin impersonation token issued', [
            'admin_id' => $admin->id,
            'target_user_id' => $user->id,
        ]);

        return $this->respondWithModelData(new AdminResource($user));
    }

   public function register(RegisterAdminRequest $request): JsonResponse
{
    $attributes = $request->validated();

    $role_id = Arr::pull($attributes, 'role_id');

    $attributes['password'] = $attributes['password'];
    $attributes['type'] = UserTypeEnum::EMPLOYEE;
    $attributes["status"] = "PENDING";

    $role = Role::findOrFail($role_id);

    $model = User::create($attributes);

    $model->assignRole($role);

    $model->refresh();
    return $this->respondWithSuccess(
        __('account created successfully') ,[
        "user" => new AdminResource($model)]
    );
}

    /**
     * Send OTP To Mobile Number.
     *
     * an API which Offers a mean to Send OTP To Mobile Number.
     * @unauthenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function sendOTP(SendOTPRequest $request): JsonResponse
    {
        return $this->respondWithArray(
            config('global.return_otp_in_response') ? [
                "verification_code" =>
                $this->authAdminService->sendOTP($request)
            ] : []
        );
    }

    /**
     * Re-Send OTP.
     *
     * an API which Offers a mean to Re-Send OTP.
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function resendOTP(Request $request): JsonResponse
    {
        return $this->respondWithArray(
            config('global.return_otp_in_response') ? [
                "verification_code" =>
                $this->authAdminService->resendOTP($request)
            ] : []
        );
    }

    /**
     * OTP Verification.
     *
     * an API which Offers a mean to verify user otp
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function verifyOTP(VerifyOTPRequest $request): JsonResponse
    {
       return $this->authAdminService->verifyOTP($request);

      
    }

    /**
     * Admin New Password.
     *
     * an API which Offers a mean to set new password for logged out Admins after verification step.
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function resetpassword(ResetPasswordRequest $request): JsonResponse
    {
        return $this->authAdminService->resetPassword($request);
    }

    /**
     * Admin Change Password.
     *
     * an API which Offers a mean to Change password for logged in Admin.
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        return $this->authAdminService->changePassword($request);
    }

    /**
     * Admin Forget Password.
     *
     * an API which Offers a mean to reset Admin password for logged out Admins.
     * @unauthenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function forgetPassword(ForgetPasswordDashboardRequest $request): JsonResponse
    {
       
        return $this->respondWithSuccess(
            __('OTP sent Successfully'),
            ["user" => new AdminResource(
                $this->authAdminService->forgetPassword($request)
            )]
        );
    }

    /**
     * Admin Profile.
     *
     * an API which Offers a mean to login a Admin
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function profile(Request $request): JsonResponse
    {
        return $this->respondWithModelData(
            new AdminResource(
                $this->authAdminService->profile($request)
            )
        );
    }

    /**
     * Admin logout.
     *
     * an API which Offers a mean to logout a Admin
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function logout(Request $request)
    {
        $this->authAdminService->logout($request);
        return $this->respondWithSuccess(
            __('Logged out Successfully')
        );
    }

    /**
     * Admin Delete Account.
     *
     * an API which Offers a mean to delete an Admin account
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function deleteAccount(Request $request)
    {
        return $this->authAdminService->deleteAccount($request);
    }
}
>>>>>>> 3b3a2e919529b8b2c610c7206d226b7267756d25
