<?php

namespace Domain\FieldService\Queries;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Employees\Models\Employee;
use Domain\FieldService\Enums\VisitStatus;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\VisitAssignment;
use Domain\FieldService\Models\WorkOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class PlannedMaintenanceCalendarQuery
{
    public const TIMEZONE = 'Europe/Amsterdam';

    public const MAX_DAYS = 45;

    public const UNPLANNED_LIMIT = 50;

    /**
     * @param  array{from: string, to: string, customer_id?: int|null, service_site_id?: int|null, employee_id?: int|null, status?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function execute(array $filters): array
    {
        $from = CarbonImmutable::createFromFormat('Y-m-d', $filters['from'], self::TIMEZONE)->startOfDay();
        $to = CarbonImmutable::createFromFormat('Y-m-d', $filters['to'], self::TIMEZONE)->startOfDay();

        if ($from->diffInDays($to) > self::MAX_DAYS) {
            throw ValidationException::withMessages([
                'to' => 'The calendar range may not exceed '.self::MAX_DAYS.' days.',
            ]);
        }

        $startUtc = $from->utc();
        $endUtc = $to->addDay()->utc();

        $visits = $this->visitQuery($filters, $startUtc, $endUtc)
            ->get()
            ->unique('id')
            ->values();

        $unplannedQuery = $this->unplannedQuery($filters);
        $unplannedTotal = (clone $unplannedQuery)->count();
        $unplanned = $unplannedQuery->limit(self::UNPLANNED_LIMIT)->get();

        return [
            'from' => $filters['from'],
            'to' => $filters['to'],
            'timezone' => self::TIMEZONE,
            'visits' => $visits->map(fn (ServiceVisit $visit): array => $this->visit($visit))->all(),
            'unplanned' => $unplanned->map(fn (PlannedMaintenance $maintenance): array => $this->unplanned($maintenance))->all(),
            'unplanned_total' => $unplannedTotal,
            'summary' => $this->summary($visits),
        ];
    }

    /**
     * @param  array{customer_id?: int|null, service_site_id?: int|null, employee_id?: int|null, status?: string|null}  $filters
     */
    private function visitQuery(array $filters, CarbonImmutable $startUtc, CarbonImmutable $endUtc): Builder
    {
        return ServiceVisit::query()
            ->whereHas('workOrder.plannedMaintenances')
            ->where('planned_start', '>=', $startUtc)
            ->where('planned_start', '<', $endUtc)
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['customer_id'] ?? null, function (Builder $query, int $customerId): void {
                $query->whereHas('workOrder', fn (Builder $workOrder) => $workOrder->where('customer_id', $customerId));
            })
            ->when($filters['service_site_id'] ?? null, function (Builder $query, int $siteId): void {
                $query->whereHas('workOrder', fn (Builder $workOrder) => $workOrder->where('service_site_id', $siteId));
            })
            ->when($filters['employee_id'] ?? null, function (Builder $query, int $employeeId): void {
                $query->whereHas('activeAssignments', fn (Builder $assignment) => $assignment->where('employee_id', $employeeId));
            })
            ->with([
                'workOrder.customer',
                'workOrder.serviceSite',
                'workOrder.plannedMaintenances',
                'activeAssignments.employee.employeeRole',
                'activeAssignments.employee.media',
            ])
            ->orderBy('planned_start')
            ->orderBy('id');
    }

    /**
     * @param  array{customer_id?: int|null, service_site_id?: int|null}  $filters
     */
    private function unplannedQuery(array $filters): Builder
    {
        return PlannedMaintenance::query()
            ->with(['customer', 'serviceSite', 'workOrders'])
            ->when($filters['customer_id'] ?? null, fn (Builder $query, int $customerId) => $query->where('customer_id', $customerId))
            ->when($filters['service_site_id'] ?? null, fn (Builder $query, int $siteId) => $query->where('service_site_id', $siteId))
            ->whereDoesntHave('workOrders.visits', function (Builder $visit): void {
                $visit->whereIn('status', [
                    VisitStatus::Scheduled->value,
                    VisitStatus::InProgress->value,
                    VisitStatus::Completed->value,
                ]);
            })
            ->orderBy('planned_date')
            ->orderBy('id');
    }

    /**
     * @return array<string, mixed>
     */
    private function visit(ServiceVisit $visit): array
    {
        $workOrder = $visit->workOrder;
        $employees = $visit->activeAssignments
            ->map(fn (VisitAssignment $assignment): ?array => $this->employee($assignment->employee))
            ->filter()
            ->unique('id')
            ->values()
            ->all();

        $maintenances = $workOrder instanceof WorkOrder && $workOrder->relationLoaded('plannedMaintenances')
            ? $workOrder->plannedMaintenances
            : collect();

        return [
            'id' => $visit->id,
            'status' => $visit->status?->value,
            'planned_start' => $this->iso($visit->planned_start),
            'planned_end' => $this->iso($visit->planned_end),
            'actual_start' => $this->iso($visit->actual_start),
            'actual_end' => $this->iso($visit->actual_end),
            'local_date' => $visit->planned_start?->timezone(self::TIMEZONE)->toDateString(),
            'work_order' => $workOrder instanceof WorkOrder ? [
                'id' => $workOrder->id,
                'number' => $workOrder->number,
                'title' => $workOrder->title,
                'status' => $workOrder->status?->value,
            ] : null,
            'planned_maintenances' => $maintenances->map(fn (PlannedMaintenance $maintenance): array => [
                'id' => $maintenance->id,
                'title' => $maintenance->title,
                'planned_date' => $maintenance->planned_date?->toDateString(),
            ])->values()->all(),
            'title' => $maintenances->first()?->title ?: $workOrder?->title,
            'customer' => $workOrder?->customer ? [
                'id' => $workOrder->customer->id,
                'name' => $workOrder->customer->name,
            ] : null,
            'service_site' => $workOrder?->serviceSite ? [
                'id' => $workOrder->serviceSite->id,
                'name' => $workOrder->serviceSite->name,
                'city' => $workOrder->serviceSite->city,
            ] : ($workOrder ? [
                'id' => $workOrder->service_site_id,
                'name' => $workOrder->site_name,
                'city' => $workOrder->site_city,
            ] : null),
            'employees' => $employees,
            'unassigned' => $employees === [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function unplanned(PlannedMaintenance $maintenance): array
    {
        $workOrder = $maintenance->workOrders->first();

        return [
            'id' => $maintenance->id,
            'title' => $maintenance->title,
            'planned_date' => $maintenance->planned_date?->toDateString(),
            'customer' => $maintenance->customer ? [
                'id' => $maintenance->customer->id,
                'name' => $maintenance->customer->name,
            ] : null,
            'service_site' => $maintenance->serviceSite ? [
                'id' => $maintenance->serviceSite->id,
                'name' => $maintenance->serviceSite->name,
                'city' => $maintenance->serviceSite->city,
            ] : null,
            'has_work_order' => $maintenance->workOrders->isNotEmpty(),
            'work_order' => $workOrder instanceof WorkOrder ? [
                'id' => $workOrder->id,
                'number' => $workOrder->number,
                'title' => $workOrder->title,
            ] : null,
            'planning_state' => $maintenance->workOrders->isEmpty() ? 'no_work_order' : 'no_visit',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function employee(?Employee $employee): ?array
    {
        if (! $employee instanceof Employee) {
            return null;
        }

        $media = $employee->getFirstMedia('image');

        return [
            'id' => $employee->id,
            'first_name' => $employee->first_name,
            'last_name' => $employee->last_name,
            'name' => trim($employee->first_name.' '.$employee->last_name),
            'initials' => $employee->initials ?: mb_strtoupper(mb_substr($employee->first_name, 0, 1).mb_substr($employee->last_name, 0, 1)),
            'role' => $employee->employeeRole?->name,
            'image' => [
                'thumb_url' => $media?->getUrl('thumb'),
            ],
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ServiceVisit>  $visits
     * @return array{scheduled: int, in_progress: int, completed: int, cancelled: int, unassigned: int, total: int}
     */
    private function summary($visits): array
    {
        return [
            'scheduled' => $visits->filter(fn (ServiceVisit $visit): bool => $visit->status === VisitStatus::Scheduled)->count(),
            'in_progress' => $visits->filter(fn (ServiceVisit $visit): bool => $visit->status === VisitStatus::InProgress)->count(),
            'completed' => $visits->filter(fn (ServiceVisit $visit): bool => $visit->status === VisitStatus::Completed)->count(),
            'cancelled' => $visits->filter(fn (ServiceVisit $visit): bool => $visit->status === VisitStatus::Cancelled)->count(),
            'unassigned' => $visits->filter(fn (ServiceVisit $visit): bool => $visit->activeAssignments->isEmpty())->count(),
            'total' => $visits->count(),
        ];
    }

    private function iso(mixed $value): ?string
    {
        return $value instanceof CarbonInterface ? $value->utc()->toIso8601String() : null;
    }
}
