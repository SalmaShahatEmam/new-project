<<<<<<< HEAD
<?php

namespace App\Http\Resources\Api\V1\Dashboard;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Api\V1\Dashboard\ReportResource;

class SiteResource extends JsonResource
{
    public function toArray($request): array
    {
        $this->loadMissing(['location', 'project', 'users']);
        $this->loadCount([
            'reports as site_report_labour' => fn ($query) => $query->where('report_type', 'labor'),
            'reports as site_report_material' => fn ($query) => $query->where('report_type', 'materials'),
            'problems as site_problem_count',
            'reports as site_equipment' => fn ($query) => $query->where('report_type', 'equipment'),
        ]);
        $this->loadMax([
            'reports as last_report_date',
            'problems as last_problem_date',
        ], 'created_at');


        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'contract_date' => $this->contract_date,
            'duration_in_months' => $this->duration_in_months,
            'location_id' => $this->location_id,
            'status' => $this->status,
            'location' => $this->location ? [
                'id' => $this->location->id,
                'name' => $this->location->name,
            ] : null,
            'project_id' => $this->project_id,
            'project' => $this->project ? [
                'id' => $this->project->id,
                'name' => $this->project->name,
            ] : null,
            'users' => $this->users->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'type' => $user->type,
            ]),
            'created_at' => $this->created_at,
            'site_report_count' => $this->site_report_count,
            'site_problem_count' => $this->site_problem_count,
            'site_report_labour_count' => $this->site_report_labour,
            'site_report_material_count' => $this->site_report_material,
            'site_equipment_count' => $this->site_equipment,
            'last_report_date' => $this->last_report_date,
            'last_problem_date' => $this->last_problem_date,
            'reports' => $this->whenLoaded('reports', fn () => ReportResource::collection($this->reports)),
        ];
    }
}
=======
<?php

namespace App\Http\Resources\Api\V1\Dashboard;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Api\V1\Dashboard\ReportResource;

class SiteResource extends JsonResource
{
    public function toArray($request): array
    {
        $this->loadMissing(['location', 'project', 'users']);
        $this->loadCount([
            'reports as site_report_labour' => fn ($query) => $query->where('report_type', 'labor'),
            'reports as site_report_material' => fn ($query) => $query->where('report_type', 'materials'),
            'problems as site_problem_count',
            'reports as site_equipment' => fn ($query) => $query->where('report_type', 'equipment'),
        ]);
        $this->loadMax([
            'reports as last_report_date',
            'problems as last_problem_date',
        ], 'created_at');


        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'contract_date' => $this->contract_date,
            'duration_in_months' => $this->duration_in_months,
            'location_id' => $this->location_id,
            'status' => $this->status,
            'location' => $this->location ? [
                'id' => $this->location->id,
                'name' => $this->location->name,
            ] : null,
            'project_id' => $this->project_id,
            'project' => $this->project ? [
                'id' => $this->project->id,
                'name' => $this->project->name,
            ] : null,
            'users' => $this->users->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'type' => $user->type,
            ]),
            'created_at' => $this->created_at,
            'site_report_count' => $this->site_report_count,
            'site_problem_count' => $this->site_problem_count,
            'site_report_labour_count' => $this->site_report_labour,
            'site_report_material_count' => $this->site_report_material,
            'site_equipment_count' => $this->site_equipment,
            'last_report_date' => $this->last_report_date,
            'last_problem_date' => $this->last_problem_date,
            'reports' => $this->whenLoaded('reports', fn () => ReportResource::collection($this->reports)),
        ];
    }
}
>>>>>>> 3b3a2e919529b8b2c610c7206d226b7267756d25
