<?php

namespace Domain\FieldService\Queries;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\FieldService\Enums\TaskStatus;
use Domain\FieldService\Enums\VisitStatus;
use Domain\FieldService\Enums\WorkOrderStatus;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\VisitAssignment;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Models\WorkOrderTask;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

class FieldServiceDashboardQuery
{
    public const TIMEZONE = 'Europe/Amsterdam';

    public const WORK_ORDER_LIMIT = 12;

    public const WORK_ORDER_PREVIEW_LIMIT = 4;

    public const TASK_LIMIT = 5;

    public const ACTIVITY_LIMIT = 8;

    public const ATTENTION_LIMIT = 4;

    public const VISIT_LIMIT = 8;

    public const UNASSIGNED_LIMIT = 3;

    public const ASSIGNMENT_LIMIT = 8;

    public const UPCOMING_DAYS = 7;

    /**
     * @return array<string, mixed>
     */
    public function execute(User $user): array
    {
        $now = CarbonImmutable::now(self::TIMEZONE);
        $todayStart = $now->startOfDay();
        $todayEnd = $todayStart->addDay();
        $weekStart = $now->startOfWeek(CarbonInterface::MONDAY)->startOfDay();
        $weekEnd = $weekStart->addWeek();

        $employee = $this->employee($user);
        $capabilities = $this->capabilities($user);

        $payload = [
            'timezone' => self::TIMEZONE,
            'local_date' => $todayStart->toDateString(),
            'week_start' => $weekStart->toDateString(),
            'mode' => $employee instanceof Employee ? 'personal' : 'general',
            'missing_employee' => $employee === null,
            'limited_access' => false,
            'display_name' => $this->displayName($user, $employee),
            'employee' => $employee instanceof Employee ? $this->employeeSummary($employee) : null,
            'capabilities' => $capabilities,
            'stats' => [
                'visits_today' => 0,
                'open_tasks' => 0,
                'active_work_orders' => 0,
                'completed_visits_this_week' => 0,
                'open_work_orders' => 0,
                'upcoming_visits' => 0,
                'unassigned_visits' => 0,
            ],
            'today_visits' => [],
            'upcoming_visits' => [],
            'unassigned_visits' => [],
            'work_orders' => [],
            'work_order_counts' => [
                'active' => 0,
                'planned' => 0,
                'in_progress' => 0,
            ],
            'tasks' => [
                'total' => 0,
                'completed' => 0,
                'open' => 0,
                'next' => [],
            ],
            'recent_assignments' => [],
            'activity' => [],
            'attention' => [],
        ];

        if (! $employee instanceof Employee) {
            return $this->general($user, $payload, $todayStart, $weekStart, $weekEnd);
        }

        $visitIds = VisitAssignment::query()
            ->where('employee_id', $employee->id)
            ->whereNull('removed_at')
            ->pluck('service_visit_id')
            ->unique()
            ->values();

        if ($visitIds->isEmpty()) {
            return $payload;
        }

        $visits = ServiceVisit::query()
            ->whereIn('id', $visitIds)
            ->with(['workOrder.customer', 'workOrder.serviceSite'])
            ->orderBy('planned_start')
            ->orderBy('id')
            ->get()
            ->filter(fn (ServiceVisit $visit): bool => $this->canViewWorkOrder($user, $visit->workOrder))
            ->values();

        $workOrders = $visits
            ->map(fn (ServiceVisit $visit): ?WorkOrder => $visit->workOrder)
            ->filter(fn (?WorkOrder $workOrder): bool => $workOrder instanceof WorkOrder)
            ->unique('id')
            ->values();

        $workOrderIds = $workOrders->pluck('id')->all();

        $todayVisits = $visits
            ->filter(fn (ServiceVisit $visit): bool => $this->inRange($visit->planned_start, $todayStart, $todayEnd))
            ->values();

        $completedThisWeek = $visits
            ->filter(function (ServiceVisit $visit) use ($weekStart, $weekEnd): bool {
                return $visit->status === VisitStatus::Completed
                    && $this->inRange($visit->actual_end, $weekStart, $weekEnd);
            })
            ->unique('id')
            ->count();

        $activeWorkOrders = $workOrders
            ->filter(fn (WorkOrder $workOrder): bool => ! $workOrder->isClosed())
            ->values();

        $tasks = $workOrderIds === []
            ? collect()
            : WorkOrderTask::query()
                ->whereIn('work_order_id', $workOrderIds)
                ->with(['workOrder', 'visit'])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

        $openTasks = $tasks->filter(fn (WorkOrderTask $task): bool => $task->status === TaskStatus::Open);
        $completedTasks = $tasks->filter(fn (WorkOrderTask $task): bool => $task->status === TaskStatus::Completed);

        $payload['stats'] = [
            'visits_today' => $todayVisits->unique('id')->count(),
            'open_tasks' => $openTasks->count(),
            'active_work_orders' => $activeWorkOrders->unique('id')->count(),
            'completed_visits_this_week' => $completedThisWeek,
        ];
        $payload['today_visits'] = $todayVisits->map(fn (ServiceVisit $visit): array => $this->visit($visit))->all();
        $payload['work_orders'] = $activeWorkOrders
            ->sortByDesc(fn (WorkOrder $workOrder): string => (string) $workOrder->updated_at)
            ->take(self::WORK_ORDER_LIMIT)
            ->values()
            ->map(fn (WorkOrder $workOrder): array => $this->workOrder($workOrder, $visits))
            ->all();
        $payload['work_order_counts'] = [
            'active' => $activeWorkOrders->count(),
            'planned' => $activeWorkOrders->filter(fn (WorkOrder $workOrder): bool => $workOrder->status === WorkOrderStatus::Planned)->count(),
            'in_progress' => $activeWorkOrders->filter(fn (WorkOrder $workOrder): bool => $workOrder->status === WorkOrderStatus::InProgress)->count(),
        ];
        $payload['tasks'] = [
            'total' => $tasks->count(),
            'completed' => $completedTasks->count(),
            'open' => $openTasks->count(),
            'next' => $openTasks
                ->sortBy(fn (WorkOrderTask $task): string => sprintf(
                    '%s-%05d-%05d',
                    $task->workOrder?->isClosed() ? '1' : '0',
                    (int) $task->sort_order,
                    (int) $task->id,
                ))
                ->take(self::TASK_LIMIT)
                ->values()
                ->map(fn (WorkOrderTask $task): array => $this->task($task, $user))
                ->all(),
        ];
        $payload['activity'] = $this->activity($workOrders);
        $payload['attention'] = $this->attention($visits, $openTasks, $todayStart, $todayEnd);

        return $payload;
    }

    private function employee(User $user): ?Employee
    {
        if (! is_int($user->employee_id) || $user->employee_id < 1) {
            return null;
        }

        return Employee::query()->find($user->employee_id);
    }

    /**
     * @return array<string, bool>
     */
    private function capabilities(User $user): array
    {
        return [
            'view_work_orders' => $user->can('view work_orders'),
            'manage_tasks' => $user->can('manage work order tasks'),
            'manage_findings' => $user->can('manage work order findings'),
            'update_work_orders' => $user->can('update work_orders'),
            'view_planned_maintenances' => $user->can('view planned_maintenances'),
            'create_work_orders' => $user->can('create work_orders'),
            'view_service_requests' => $user->can('view service_requests'),
            'manage_visits' => $user->can('manage work order visits'),
            'assign_employees' => $user->can('assign work order employees'),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function general(User $user, array $payload, CarbonImmutable $todayStart, CarbonImmutable $weekStart, CarbonImmutable $weekEnd): array
    {
        if (! $user->can('view work_orders')) {
            $payload['limited_access'] = true;

            return $payload;
        }

        $upcomingEnd = $todayStart->addDays(self::UPCOMING_DAYS);
        $workOrders = WorkOrder::query()
            ->with(['customer', 'serviceSite'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (WorkOrder $workOrder): bool => $this->canViewWorkOrder($user, $workOrder))
            ->values();

        $workOrderIds = $workOrders->pluck('id')->all();
        $openWorkOrders = $workOrders
            ->filter(fn (WorkOrder $workOrder): bool => ! $workOrder->isClosed())
            ->values();

        $visits = $workOrderIds === []
            ? collect()
            : ServiceVisit::query()
                ->whereIn('work_order_id', $workOrderIds)
                ->with(['workOrder.customer', 'workOrder.serviceSite', 'activeAssignments.employee'])
                ->orderBy('planned_start')
                ->orderBy('id')
                ->get();

        $upcomingVisits = $visits
            ->filter(fn (ServiceVisit $visit): bool => $visit->status === VisitStatus::Scheduled
                && $this->inRange($visit->planned_start, $todayStart, $upcomingEnd))
            ->values();

        $unassignedVisits = $visits
            ->filter(fn (ServiceVisit $visit): bool => $visit->status === VisitStatus::Scheduled
                && $visit->activeAssignments->isEmpty())
            ->values();

        $completedThisWeek = $visits
            ->filter(function (ServiceVisit $visit) use ($weekStart, $weekEnd): bool {
                return $visit->status === VisitStatus::Completed
                    && $this->inRange($visit->actual_end, $weekStart, $weekEnd);
            })
            ->unique('id')
            ->count();

        $payload['stats']['open_work_orders'] = $openWorkOrders->unique('id')->count();
        $payload['stats']['upcoming_visits'] = $upcomingVisits->unique('id')->count();
        $payload['stats']['unassigned_visits'] = $unassignedVisits->unique('id')->count();
        $payload['stats']['completed_visits_this_week'] = $completedThisWeek;
        $payload['stats']['active_work_orders'] = $openWorkOrders->count();
        $payload['upcoming_visits'] = $upcomingVisits
            ->take(self::VISIT_LIMIT)
            ->values()
            ->map(fn (ServiceVisit $visit): array => $this->generalVisit($visit))
            ->all();
        $payload['unassigned_visits'] = $unassignedVisits
            ->sortBy(fn (ServiceVisit $visit): string => sprintf(
                '%s-%s-%05d',
                $visit->planned_start instanceof CarbonInterface
                    && CarbonImmutable::parse($visit->planned_start)->utc()->greaterThanOrEqualTo($todayStart->utc())
                    ? '0'
                    : '1',
                $visit->planned_start instanceof CarbonInterface
                    ? CarbonImmutable::parse($visit->planned_start)->utc()->toIso8601String()
                    : '',
                (int) $visit->id,
            ))
            ->take(self::UNASSIGNED_LIMIT)
            ->values()
            ->map(fn (ServiceVisit $visit): array => $this->generalVisit($visit))
            ->all();
        $payload['work_orders'] = $openWorkOrders
            ->take(self::WORK_ORDER_LIMIT)
            ->merge($openWorkOrders->filter(fn (WorkOrder $workOrder): bool => $workOrder->status === WorkOrderStatus::Planned)->take(self::WORK_ORDER_PREVIEW_LIMIT))
            ->merge($openWorkOrders->filter(fn (WorkOrder $workOrder): bool => $workOrder->status === WorkOrderStatus::InProgress)->take(self::WORK_ORDER_PREVIEW_LIMIT))
            ->unique('id')
            ->values()
            ->map(fn (WorkOrder $workOrder): array => $this->workOrder($workOrder, $visits))
            ->all();
        $payload['work_order_counts'] = [
            'active' => $openWorkOrders->count(),
            'planned' => $openWorkOrders->filter(fn (WorkOrder $workOrder): bool => $workOrder->status === WorkOrderStatus::Planned)->count(),
            'in_progress' => $openWorkOrders->filter(fn (WorkOrder $workOrder): bool => $workOrder->status === WorkOrderStatus::InProgress)->count(),
        ];
        $payload['recent_assignments'] = $this->recentAssignments($workOrderIds);
        $payload['activity'] = $this->activity($workOrders);

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function generalVisit(ServiceVisit $visit): array
    {
        $payload = $this->visit($visit);
        $employees = $visit->activeAssignments
            ->map(fn (VisitAssignment $assignment): ?array => $assignment->employee instanceof Employee ? $this->employeeSummary($assignment->employee) : null)
            ->filter()
            ->values()
            ->all();

        $payload['employees'] = $employees;
        $payload['unassigned'] = $employees === [];

        return $payload;
    }

    /**
     * @param  list<int>  $workOrderIds
     * @return list<array<string, mixed>>
     */
    private function recentAssignments(array $workOrderIds): array
    {
        if ($workOrderIds === []) {
            return [];
        }

        return VisitAssignment::query()
            ->whereNull('removed_at')
            ->whereHas('visit', fn ($query) => $query->whereIn('work_order_id', $workOrderIds))
            ->with(['employee', 'visit.workOrder'])
            ->orderByDesc('assigned_at')
            ->orderByDesc('id')
            ->limit(self::ASSIGNMENT_LIMIT)
            ->get()
            ->map(function (VisitAssignment $assignment): array {
                $visit = $assignment->visit;
                $workOrder = $visit?->workOrder;
                $employee = $assignment->employee;

                return [
                    'id' => $assignment->id,
                    'role' => $assignment->role?->value,
                    'assigned_at' => $this->iso($assignment->assigned_at),
                    'employee' => $employee instanceof Employee ? $this->employeeSummary($employee) : null,
                    'visit' => $visit instanceof ServiceVisit ? [
                        'id' => $visit->id,
                        'status' => $visit->status?->value,
                        'planned_start' => $this->iso($visit->planned_start),
                        'local_date' => $visit->planned_start?->timezone(self::TIMEZONE)->toDateString(),
                    ] : null,
                    'work_order' => $workOrder instanceof WorkOrder ? [
                        'id' => $workOrder->id,
                        'number' => $workOrder->number,
                        'title' => $workOrder->title,
                    ] : null,
                ];
            })
            ->all();
    }

    private function displayName(User $user, ?Employee $employee): string
    {
        if ($employee instanceof Employee && filled($employee->first_name)) {
            return (string) $employee->first_name;
        }

        $name = trim((string) $user->name);

        return $name !== '' ? explode(' ', $name)[0] : '';
    }

    /**
     * @return array{id: int, first_name: string, last_name: string, name: string}
     */
    private function employeeSummary(Employee $employee): array
    {
        return [
            'id' => $employee->id,
            'first_name' => (string) $employee->first_name,
            'last_name' => (string) $employee->last_name,
            'name' => trim($employee->first_name.' '.$employee->last_name),
        ];
    }

    private function canViewWorkOrder(User $user, mixed $workOrder): bool
    {
        return $workOrder instanceof WorkOrder && $user->can('view', $workOrder);
    }

    private function inRange(mixed $value, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        if (! $value instanceof CarbonInterface) {
            return false;
        }

        $instant = CarbonImmutable::parse($value)->utc();

        return $instant->greaterThanOrEqualTo($start->utc()) && $instant->lessThan($end->utc());
    }

    /**
     * @return array<string, mixed>
     */
    private function visit(ServiceVisit $visit): array
    {
        $workOrder = $visit->workOrder;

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
            'customer' => $this->customer($workOrder),
            'service_site' => $this->site($workOrder),
        ];
    }

    /**
     * @param  Collection<int, ServiceVisit>  $visits
     * @return array<string, mixed>
     */
    private function workOrder(WorkOrder $workOrder, Collection $visits): array
    {
        $related = $visits->where('work_order_id', $workOrder->id);

        return [
            'id' => $workOrder->id,
            'number' => $workOrder->number,
            'title' => $workOrder->title,
            'status' => $workOrder->status?->value,
            'closed' => $workOrder->isClosed(),
            'visit_count' => $related->unique('id')->count(),
            'customer' => $this->customer($workOrder),
            'service_site' => $this->site($workOrder),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function task(WorkOrderTask $task, User $user): array
    {
        $workOrder = $task->workOrder;
        $closed = $workOrder instanceof WorkOrder && $workOrder->isClosed();

        return [
            'id' => $task->id,
            'title' => $task->title,
            'status' => $task->status?->value,
            'work_order' => $workOrder instanceof WorkOrder ? [
                'id' => $workOrder->id,
                'number' => $workOrder->number,
                'title' => $workOrder->title,
                'status' => $workOrder->status?->value,
                'closed' => $closed,
            ] : null,
            'visit' => $task->visit instanceof ServiceVisit ? [
                'id' => $task->visit->id,
                'planned_start' => $this->iso($task->visit->planned_start),
                'status' => $task->visit->status?->value,
            ] : null,
            'can_complete' => $user->can('manage work order tasks') && ! $closed && $task->status === TaskStatus::Open,
        ];
    }

    /**
     * @param  Collection<int, WorkOrder>  $workOrders
     * @return list<array<string, mixed>>
     */
    private function activity(Collection $workOrders): array
    {
        $ids = $workOrders->pluck('id')->all();
        if ($ids === []) {
            return [];
        }

        $numbers = $workOrders->mapWithKeys(fn (WorkOrder $workOrder): array => [$workOrder->id => $workOrder->number]);
        $titles = $workOrders->mapWithKeys(fn (WorkOrder $workOrder): array => [$workOrder->id => $workOrder->title]);
        $morph = (new WorkOrder)->getMorphClass();

        return Activity::query()
            ->with('causer')
            ->where('log_name', 'work_orders')
            ->where('subject_type', $morph)
            ->whereIn('subject_id', $ids)
            ->latest('id')
            ->limit(self::ACTIVITY_LIMIT)
            ->get()
            ->map(function (Activity $activity) use ($numbers, $titles): array {
                $causer = $activity->causer;
                $workOrderId = (int) $activity->subject_id;

                return [
                    'id' => $activity->id,
                    'event' => $activity->event ?: $activity->description,
                    'work_order_id' => $workOrderId,
                    'work_order_number' => $numbers[$workOrderId] ?? null,
                    'work_order_title' => $titles[$workOrderId] ?? null,
                    'actor' => $causer instanceof User ? $causer->name : null,
                    'created_at' => $activity->created_at?->utc()->toIso8601String(),
                ];
            })
            ->all();
    }

    /**
     * @param  Collection<int, ServiceVisit>  $visits
     * @param  Collection<int, WorkOrderTask>  $openTasks
     * @return list<array<string, mixed>>
     */
    private function attention(Collection $visits, Collection $openTasks, CarbonImmutable $todayStart, CarbonImmutable $todayEnd): array
    {
        $items = [];

        $inProgress = $visits->first(fn (ServiceVisit $visit): bool => $visit->status === VisitStatus::InProgress);
        if ($inProgress instanceof ServiceVisit) {
            $items[] = $this->attentionItem('visit_in_progress', $inProgress);
        }

        $upcoming = $visits
            ->filter(function (ServiceVisit $visit) use ($todayStart): bool {
                return $visit->status === VisitStatus::Scheduled
                    && $visit->planned_start instanceof CarbonInterface
                    && CarbonImmutable::parse($visit->planned_start)->utc()->greaterThanOrEqualTo($todayStart->utc());
            })
            ->sortBy('planned_start')
            ->first();

        if ($upcoming instanceof ServiceVisit && (! $inProgress instanceof ServiceVisit || $upcoming->id !== $inProgress->id)) {
            $items[] = $this->attentionItem(
                $this->inRange($upcoming->planned_start, $todayStart, $todayEnd) ? 'visit_today' : 'visit_upcoming',
                $upcoming,
            );
        }

        $openOnActive = $openTasks->filter(fn (WorkOrderTask $task): bool => $task->workOrder instanceof WorkOrder && ! $task->workOrder->isClosed());
        if ($openOnActive->isNotEmpty()) {
            $first = $openOnActive->first();
            $workOrder = $first?->workOrder;
            if ($workOrder instanceof WorkOrder) {
                $items[] = [
                    'type' => 'open_tasks',
                    'count' => $openOnActive->count(),
                    'work_order_id' => $workOrder->id,
                    'work_order_number' => $workOrder->number,
                    'title' => $workOrder->title,
                    'visit_id' => $first?->service_visit_id,
                    'planned_start' => null,
                ];
            }
        }

        return array_slice($items, 0, self::ATTENTION_LIMIT);
    }

    /**
     * @return array<string, mixed>
     */
    private function attentionItem(string $type, ServiceVisit $visit): array
    {
        $workOrder = $visit->workOrder;

        return [
            'type' => $type,
            'count' => 1,
            'work_order_id' => $workOrder?->id,
            'work_order_number' => $workOrder?->number,
            'title' => $workOrder?->title,
            'visit_id' => $visit->id,
            'planned_start' => $this->iso($visit->planned_start),
        ];
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private function customer(?WorkOrder $workOrder): ?array
    {
        if (! $workOrder instanceof WorkOrder) {
            return null;
        }

        if ($workOrder->customer) {
            return [
                'id' => $workOrder->customer->id,
                'name' => $workOrder->customer->name,
            ];
        }

        return filled($workOrder->customer_name) ? [
            'id' => (int) $workOrder->customer_id,
            'name' => (string) $workOrder->customer_name,
        ] : null;
    }

    /**
     * @return array{id: int|null, name: string|null, city: string|null}|null
     */
    private function site(?WorkOrder $workOrder): ?array
    {
        if (! $workOrder instanceof WorkOrder) {
            return null;
        }

        if ($workOrder->serviceSite) {
            return [
                'id' => $workOrder->serviceSite->id,
                'name' => $workOrder->serviceSite->name,
                'city' => $workOrder->serviceSite->city,
            ];
        }

        return [
            'id' => $workOrder->service_site_id,
            'name' => $workOrder->site_name,
            'city' => $workOrder->site_city,
        ];
    }

    private function iso(mixed $value): ?string
    {
        return $value instanceof CarbonInterface ? $value->utc()->toIso8601String() : null;
    }
}
