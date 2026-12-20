<?php

namespace Domain\FieldService\Support;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\ServiceRequest;
use Spatie\Activitylog\Models\Activity;

final class ServiceRequestActivity
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function record(ServiceRequest $serviceRequest, string $event, array $properties = [], ?User $actor = null): void
    {
        $logger = activity('service_requests')
            ->performedOn($serviceRequest)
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
    public static function timeline(ServiceRequest $serviceRequest): array
    {
        return Activity::query()
            ->with('causer')
            ->where('log_name', 'service_requests')
            ->where('subject_type', $serviceRequest->getMorphClass())
            ->where('subject_id', $serviceRequest->getKey())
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
