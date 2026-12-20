<?php

namespace Application\API\FieldService\Resources;

use Carbon\CarbonInterface;
use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\FieldService\Enums\TaskStatus;
use Domain\FieldService\Enums\VisitStatus;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\VisitAssignment;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Models\WorkOrderFinding;
use Domain\FieldService\Models\WorkOrderMaterial;
use Domain\FieldService\Models\WorkOrderTask;
use Domain\Support\Http\Resources\BaseResource;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** @property-read WorkOrder $resource */
class WorkOrderResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        $order = $this->resource;
        $detailed = ! $request->routeIs('v1.work-orders.index');

        $payload = $this->withAttributes([
            'number',
            'title',
            'description',
            'customer_id',
            'service_site_id',
            'contact_name',
            'contact_email',
            'contact_phone',
            'customer_reference',
            'resolution',
            'created_by',
            'customer_name',
            'site_name',
            'site_street',
            'site_postal_code',
            'site_city',
            'site_country',
        ], [
            'type' => $order->type?->value,
            'priority' => $order->priority?->value,
            'status' => $order->status?->value,
            'source' => $order->source?->value,
            'requested_date' => $order->requested_date?->toDateString(),
            'due_date' => $order->due_date?->toDateString(),
            'completed_at' => $this->iso($order->completed_at),
            'customer' => $order->relationLoaded('customer') && $order->customer ? [
                'id' => $order->customer->id,
                'name' => $order->customer->name,
                'email' => $order->customer->email,
                'phone' => $order->customer->phone,
            ] : null,
            'service_site' => $order->relationLoaded('serviceSite') && $order->serviceSite ? [
                'id' => $order->serviceSite->id,
                'name' => $order->serviceSite->name,
                'street' => $order->serviceSite->street,
                'postal_code' => $order->serviceSite->postal_code,
                'city' => $order->serviceSite->city,
                'country' => $order->serviceSite->country,
                'instructions' => $order->serviceSite->instructions,
            ] : null,
            'next_visit_at' => $this->iso($this->nextVisit()?->planned_start),
            'assignee_names' => $this->assigneeNames(),
            'allowed_transitions' => array_map(
                fn ($status) => $status->value,
                $order->status?->transitions() ?? [],
            ),
        ]);

        if ($detailed) {
            $payload['visits'] = $order->relationLoaded('visits')
                ? $order->visits->map(fn (ServiceVisit $visit): array => $this->visit($visit))->values()->all()
                : [];
            $payload['tasks'] = $order->relationLoaded('tasks')
                ? $order->tasks->map(fn (WorkOrderTask $task): array => $this->task($task))->values()->all()
                : [];
            $payload['materials'] = $order->relationLoaded('materials')
                ? $order->materials->map(fn (WorkOrderMaterial $material): array => $this->material($material))->values()->all()
                : [];
            $payload['findings'] = $order->relationLoaded('findings')
                ? $order->findings->map(fn (WorkOrderFinding $finding): array => $this->finding($finding))->values()->all()
                : [];
            $payload['attachments'] = $order->getMedia('attachments')->map(fn (Media $media): array => [
                'id' => $media->id,
                'name' => $media->name,
                'filename' => $media->file_name,
                'mime' => $media->mime_type,
                'size' => $media->size,
                'service_visit_id' => $media->getCustomProperty('service_visit_id'),
                'created_at' => $this->iso($media->created_at),
            ])->values()->all();
            $tasks = $order->relationLoaded('tasks') ? $order->tasks : collect();
            $payload['task_summary'] = [
                'total' => $tasks->count(),
                'completed' => $tasks->filter(fn (WorkOrderTask $task): bool => $task->status === TaskStatus::Completed)->count(),
            ];
            $payload['material_totals'] = $this->materialTotals();
            $payload['service_requests'] = $order->relationLoaded('serviceRequests')
                ? $order->serviceRequests->map(fn ($request): array => [
                    'id' => $request->id,
                    'reference' => $request->reference,
                    'title' => $request->title,
                ])->values()->all()
                : [];
            $payload['planned_maintenances'] = $order->relationLoaded('plannedMaintenances')
                ? $order->plannedMaintenances->map(fn ($maintenance): array => [
                    'id' => $maintenance->id,
                    'title' => $maintenance->title,
                    'planned_date' => $maintenance->planned_date?->toDateString(),
                ])->values()->all()
                : [];
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function visit(ServiceVisit $visit): array
    {
        return [
            'id' => $visit->id,
            'status' => $visit->status?->value,
            'planned_start' => $this->iso($visit->planned_start),
            'planned_end' => $this->iso($visit->planned_end),
            'actual_start' => $this->iso($visit->actual_start),
            'actual_end' => $this->iso($visit->actual_end),
            'notes' => $visit->notes,
            'completion_notes' => $visit->completion_notes,
            'assignments' => $visit->relationLoaded('assignments')
                ? $visit->assignments->map(fn (VisitAssignment $assignment): array => $this->assignment($assignment))->values()->all()
                : [],
            'findings' => $this->resource->relationLoaded('findings')
                ? $this->resource->findings
                    ->filter(fn (WorkOrderFinding $finding): bool => $finding->service_visit_id === $visit->id)
                    ->map(fn (WorkOrderFinding $finding): array => $this->finding($finding))
                    ->values()
                    ->all()
                : [],
            'finding_count' => $this->resource->relationLoaded('findings')
                ? $this->resource->findings->filter(fn (WorkOrderFinding $finding): bool => $finding->service_visit_id === $visit->id)->count()
                : 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function finding(WorkOrderFinding $finding): array
    {
        $creator = $finding->relationLoaded('creator') ? $finding->creator : null;
        $visit = $finding->relationLoaded('visit') ? $finding->visit : null;

        return [
            'id' => $finding->id,
            'work_order_id' => $finding->work_order_id,
            'service_visit_id' => $finding->service_visit_id,
            'title' => $finding->title,
            'description' => $finding->description,
            'created_by' => $finding->created_by,
            'created_by_name' => $creator instanceof User ? $creator->name : null,
            'created_at' => $this->iso($finding->created_at),
            'updated_at' => $this->iso($finding->updated_at),
            'visit' => $visit instanceof ServiceVisit ? [
                'id' => $visit->id,
                'planned_start' => $this->iso($visit->planned_start),
                'planned_end' => $this->iso($visit->planned_end),
                'status' => $visit->status?->value,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function assignment(VisitAssignment $assignment): array
    {
        $employee = $assignment->relationLoaded('employee') ? $assignment->employee : null;

        return [
            'id' => $assignment->id,
            'employee_id' => $assignment->employee_id,
            'role' => $assignment->role?->value,
            'assigned_at' => $this->iso($assignment->assigned_at),
            'accepted_at' => $this->iso($assignment->accepted_at),
            'removed_at' => $this->iso($assignment->removed_at),
            'employee' => $employee instanceof Employee ? [
                'id' => $employee->id,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'initials' => $employee->initials ?: $this->initials($employee),
                'name' => trim($employee->first_name.' '.$employee->last_name),
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function task(WorkOrderTask $task): array
    {
        $employee = $task->relationLoaded('completedBy') ? $task->completedBy : null;

        return [
            'id' => $task->id,
            'service_visit_id' => $task->service_visit_id,
            'title' => $task->title,
            'description' => $task->description,
            'status' => $task->status?->value,
            'sort_order' => $task->sort_order,
            'completed_by' => $task->completed_by,
            'completed_at' => $this->iso($task->completed_at),
            'completed_by_name' => $employee instanceof Employee
                ? trim($employee->first_name.' '.$employee->last_name)
                : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function material(WorkOrderMaterial $material): array
    {
        return [
            'id' => $material->id,
            'service_visit_id' => $material->service_visit_id,
            'name' => $material->name,
            'unit' => $material->unit,
            'planned_quantity' => $material->planned_quantity,
            'used_quantity' => $material->used_quantity,
            'notes' => $material->notes,
            'catalog_reference' => $material->catalog_reference,
        ];
    }

    /**
     * @return list<array{unit: string, planned: string, used: string}>
     */
    private function materialTotals(): array
    {
        if (! $this->resource->relationLoaded('materials')) {
            return [];
        }

        return $this->resource->materials
            ->groupBy(fn (WorkOrderMaterial $material): string => $material->unit ?: 'stuks')
            ->map(fn ($rows, string $unit): array => [
                'unit' => $unit,
                'planned' => number_format((float) $rows->sum(fn (WorkOrderMaterial $row): float => (float) $row->planned_quantity), 2, '.', ''),
                'used' => number_format((float) $rows->sum(fn (WorkOrderMaterial $row): float => (float) $row->used_quantity), 2, '.', ''),
            ])
            ->values()
            ->all();
    }

    private function nextVisit(): ?ServiceVisit
    {
        if (! $this->resource->relationLoaded('visits')) {
            return null;
        }

        return $this->resource->visits
            ->filter(fn (ServiceVisit $visit): bool => ! in_array($visit->status, [VisitStatus::Completed, VisitStatus::Cancelled], true))
            ->sortBy(fn (ServiceVisit $visit): int => $visit->planned_start?->getTimestamp() ?? PHP_INT_MAX)
            ->first();
    }

    private function assigneeNames(): string
    {
        if (! $this->resource->relationLoaded('visits')) {
            return '';
        }

        return $this->resource->visits
            ->flatMap(fn (ServiceVisit $visit) => $visit->relationLoaded('assignments') ? $visit->assignments : collect())
            ->filter(fn (VisitAssignment $assignment): bool => $assignment->removed_at === null)
            ->map(function (VisitAssignment $assignment): string {
                $employee = $assignment->relationLoaded('employee') ? $assignment->employee : null;

                return $employee instanceof Employee ? trim($employee->first_name.' '.$employee->last_name) : '';
            })
            ->filter()
            ->unique()
            ->implode(', ');
    }

    private function initials(Employee $employee): string
    {
        return mb_strtoupper(mb_substr($employee->first_name, 0, 1).mb_substr($employee->last_name, 0, 1));
    }

    private function iso(mixed $value): ?string
    {
        return $value instanceof CarbonInterface ? $value->utc()->toIso8601String() : null;
    }
}
