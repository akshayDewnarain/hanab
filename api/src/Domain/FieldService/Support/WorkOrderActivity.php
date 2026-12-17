<?php

namespace Domain\FieldService\Support;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\WorkOrder;
use Spatie\Activitylog\Models\Activity;

final class WorkOrderActivity
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function record(WorkOrder $workOrder, string $event, array $properties = [], ?User $actor = null): void
    {
        $logger = activity('work_orders')
            ->performedOn($workOrder)
            ->event($event)
            ->withProperties($properties);

        $actor ??= auth()->user();
        if ($actor instanceof User) {
            $logger->causedBy($actor);
        }

        $logger->log($event);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function timeline(WorkOrder $workOrder): array
    {
        return Activity::query()
            ->with('causer')
            ->where('log_name', 'work_orders')
            ->where('subject_type', $workOrder->getMorphClass())
            ->where('subject_id', $workOrder->getKey())
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(function (Activity $activity): array {
                $causer = $activity->causer;

                return [
                    'id' => $activity->id,
                    'event' => $activity->event ?: $activity->description,
                    'properties' => $activity->properties?->toArray() ?? [],
                    'actor' => $causer instanceof User ? $causer->name : null,
                    'created_at' => $activity->created_at?->utc()->toIso8601String(),
                ];
            })
            ->all();
    }
}
