<<<<<<< HEAD
<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Dashboard\RoleRequest;
use App\Http\Resources\Api\RoleResource;
use App\Models\Permission;
use App\Models\Role;
use App\Repositories\Contracts\RoleContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

class RoleController extends BaseApiController
{
    /**
     * RoleController constructor.
     * @param RoleContract $repository
     */
    public function __construct(RoleContract $repository)
    {
        parent::__construct($repository, RoleResource::class, 'roles');
    }

    /**
     * @param RoleRequest $request
     * @return JsonResponse
     */
    public function store(RoleRequest $request): JsonResponse
    {
        $role = $this->repository->create([
            'name' => $request['name'],
            'slug' => $request['name']['en'] ?? null,
        ]);

        $permissionIds = $request->input('role_permissions', []);

        $permissions = Permission::whereIn('id', $permissionIds)->get();

        $role->syncPermissions($permissions);
     //   $requestPermissions = $request['role_permissions'] ? array_filter(Arr::flatten(array_values($request['role_permissions']))) : [];
     //   $role->syncPermissions($requestPermissions);
        return $this->respondWithSuccess(__('role added successfully'), [
            'role' => new RoleResource($role),
        ]);
    }


    /**
     * Display the specified resource.
     *
     * @param Role $role
     * @return JsonResponse
     */
    public function show(Role $role): JsonResponse
    {
        return $this->respondWithSuccess(__('role details'), [
            'role' => (new RoleResource($role->load('permissions'))),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param Role $role
     *
     */
    public function edit(Role $role)
    {
        //
    }


    /**
     * Update the specified resource in storage.
     *
     * @param RoleRequest $request
     * @param Role $role
     * @return JsonResponse
     */
    public function update(RoleRequest $request, Role $role): JsonResponse
    {
        $role = $this->repository->update($role, $request->all());
          $permissionIds = $request->input('role_permissions', []);

        $permissions = Permission::whereIn('id', $permissionIds)->get();

        $role->syncPermissions($permissions);
    /*     $requestPermissions = $request['role_permissions'] ? array_filter(Arr::flatten(array_values($request['role_permissions']))) : [];
        $role->syncPermissions($requestPermissions);
       */  return $this->respondWithSuccess(__('role updated successfully'), [
            'role' => (new RoleResource($role->load('permissions'))),
        ]);
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param Role $role
     *
     * @return JsonResponse
     */
    public function destroy(Role $role): JsonResponse
    {
        $flag = $this->repository->remove($role);
        if (!$flag) {
            return $this->respondWithError(__('cannot delete role because it related to users'));
        }
        return $this->respondWithSuccess(__('role deleted successfully'));
    }
}
=======
<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Dashboard\RoleRequest;
use App\Http\Resources\Api\RoleResource;
use App\Models\Permission;
use App\Models\Role;
use App\Repositories\Contracts\RoleContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

class RoleController extends BaseApiController
{
    /**
     * RoleController constructor.
     * @param RoleContract $repository
     */
    public function __construct(RoleContract $repository)
    {
        parent::__construct($repository, RoleResource::class, 'roles');
    }

    /**
     * @param RoleRequest $request
     * @return JsonResponse
     */
    public function store(RoleRequest $request): JsonResponse
    {
        $role = $this->repository->create([
            'name' => $request['name'],
            'slug' => $request['name']['en'] ?? null,
        ]);

        $permissionIds = $request->input('role_permissions', []);

        $permissions = Permission::whereIn('id', $permissionIds)->get();

        $role->syncPermissions($permissions);
     //   $requestPermissions = $request['role_permissions'] ? array_filter(Arr::flatten(array_values($request['role_permissions']))) : [];
     //   $role->syncPermissions($requestPermissions);
        return $this->respondWithSuccess(__('role added successfully'), [
            'role' => new RoleResource($role),
        ]);
    }


    /**
     * Display the specified resource.
     *
     * @param Role $role
     * @return JsonResponse
     */
    public function show(Role $role): JsonResponse
    {
        return $this->respondWithSuccess(__('role details'), [
            'role' => (new RoleResource($role->load('permissions'))),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param Role $role
     *
     */
    public function edit(Role $role)
    {
        //
    }


    /**
     * Update the specified resource in storage.
     *
     * @param RoleRequest $request
     * @param Role $role
     * @return JsonResponse
     */
    public function update(RoleRequest $request, Role $role): JsonResponse
    {
        $role = $this->repository->update($role, $request->all());
          $permissionIds = $request->input('role_permissions', []);

        $permissions = Permission::whereIn('id', $permissionIds)->get();

        $role->syncPermissions($permissions);
    /*     $requestPermissions = $request['role_permissions'] ? array_filter(Arr::flatten(array_values($request['role_permissions']))) : [];
        $role->syncPermissions($requestPermissions);
       */  return $this->respondWithSuccess(__('role updated successfully'), [
            'role' => (new RoleResource($role->load('permissions'))),
        ]);
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param Role $role
     *
     * @return JsonResponse
     */
    public function destroy(Role $role): JsonResponse
    {
        $flag = $this->repository->remove($role);
        if (!$flag) {
            return $this->respondWithError(__('cannot delete role because it related to users'));
        }
        return $this->respondWithSuccess(__('role deleted successfully'));
    }
}
>>>>>>> 3b3a2e919529b8b2c610c7206d226b7267756d25
