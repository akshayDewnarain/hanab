<?php

namespace Application\API\FieldService\Controllers;

use Application\API\FieldService\Resources\PortalServiceRequestResource;
use Domain\FieldService\Actions\CreatePortalServiceRequestAction;
use Domain\FieldService\Enums\ServiceRequestPreferredWindow;
use Domain\FieldService\Enums\ServiceRequestStatus;
use Domain\FieldService\Enums\ServiceRequestType;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\ServiceRequestCustomerUpdate;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Support\CustomerPortalAccess;
use Domain\FieldService\Support\WorkOrderGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerPortalController
{
    public function me(): JsonResponse
    {
        $membership = CustomerPortalAccess::membership(WorkOrderGuard::user());
        $sites = CustomerPortalAccess::sites($membership);

        return response()->json([
            'data' => [
                'access_level' => $membership->access_level?->value,
                'customer' => [
                    'id' => $membership->customer->id,
                    'name' => $membership->customer->name,
                    'email' => $membership->customer->email,
                    'phone' => $membership->customer->phone,
                ],
                'user' => [
                    'id' => $membership->user_id,
                    'name' => WorkOrderGuard::user()->name,
                    'email' => WorkOrderGuard::user()->email,
                ],
                'service_sites' => $sites->map(fn (ServiceSite $site): array => $this->sitePayload($site))->values()->all(),
            ],
        ]);
    }

    public function summary(): JsonResponse
    {
        $membership = CustomerPortalAccess::membership(WorkOrderGuard::user());
        $requests = CustomerPortalAccess::requests($membership);
        $recent = (clone $requests)
            ->with(['customer', 'serviceSite'])
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $updates = ServiceRequestCustomerUpdate::query()
            ->whereIn('service_request_id', (clone $requests)->select('id'))
            ->with(['serviceRequest:id,reference,title'])
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'open_requests' => (clone $requests)->where('status', '!=', ServiceRequestStatus::Handled->value)->count(),
                'in_review_requests' => (clone $requests)->where('status', ServiceRequestStatus::InReview->value)->count(),
                'service_sites' => CustomerPortalAccess::sites($membership)->count(),
                'recent_requests' => PortalServiceRequestResource::collection($recent)->resolve(),
                'recent_updates' => $updates->map(fn (ServiceRequestCustomerUpdate $update): array => [
                    'id' => $update->id,
                    'message' => $update->message,
                    'created_at' => $update->created_at?->utc()->toIso8601String(),
                    'service_request' => $update->serviceRequest ? [
                        'id' => $update->serviceRequest->id,
                        'reference' => $update->serviceRequest->reference,
                        'title' => $update->serviceRequest->title,
                    ] : null,
                ])->values()->all(),
            ],
        ]);
    }

    public function serviceSites(): JsonResponse
    {
        $membership = CustomerPortalAccess::membership(WorkOrderGuard::user());

        return response()->json([
            'data' => CustomerPortalAccess::sites($membership)
                ->map(fn (ServiceSite $site): array => $this->sitePayload($site))
                ->values()
                ->all(),
        ]);
    }

    public function serviceRequests(Request $request): JsonResponse
    {
        $membership = CustomerPortalAccess::membership(WorkOrderGuard::user());
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(ServiceRequestStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = CustomerPortalAccess::requests($membership)
            ->with(['customer', 'serviceSite'])
            ->orderByDesc('received_at')
            ->orderByDesc('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $search = trim((string) ($validated['search'] ?? ''));
        if ($search !== '') {
            $query->where(function ($inner) use ($search): void {
                $term = '%'.str_replace(' ', '%', $search).'%';
                $inner->where('reference', 'LIKE', $term)
                    ->orWhere('title', 'LIKE', $term)
                    ->orWhere('description', 'LIKE', $term)
                    ->orWhereHas('serviceSite', fn ($site) => $site->where('name', 'LIKE', $term));
            });
        }

        $page = $query->paginate((int) ($validated['per_page'] ?? 25));

        return PortalServiceRequestResource::collection($page)->response();
    }

    public function storeServiceRequest(Request $request): JsonResponse
    {
        $user = WorkOrderGuard::user();
        $membership = CustomerPortalAccess::membership($user);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'service_site_id' => ['required', 'integer', Rule::exists('service_sites', 'id')],
            'request_type' => ['nullable', Rule::enum(ServiceRequestType::class)],
            'preferred_service_date' => ['nullable', 'date', 'after_or_equal:today'],
            'preferred_time_window' => ['nullable', Rule::enum(ServiceRequestPreferredWindow::class)],
            'reporter_name' => ['nullable', 'string', 'max:255'],
            'reporter_email' => ['nullable', 'email', 'max:255'],
            'reporter_phone' => ['nullable', 'string', 'max:50'],
            'customer_id' => ['prohibited'],
            'created_by' => ['prohibited'],
        ]);

        if (! CustomerPortalAccess::canUseSite($membership, (int) $validated['service_site_id'])) {
            throw ValidationException::withMessages([
                'service_site_id' => __('field_service.portal_site_unauthorized'),
            ]);
        }

        $serviceRequest = CreatePortalServiceRequestAction::make()->execute($membership, $user, $validated);
        $serviceRequest->load(['customer', 'serviceSite']);

        return PortalServiceRequestResource::make($serviceRequest)->response()->setStatusCode(201);
    }

    public function showServiceRequest(int $serviceRequest): JsonResponse
    {
        $membership = CustomerPortalAccess::membership(WorkOrderGuard::user());
        $record = CustomerPortalAccess::requests($membership)
            ->with(['customer', 'serviceSite', 'customerUpdates'])
            ->whereKey($serviceRequest)
            ->first();

        abort_unless($record instanceof ServiceRequest, 404);

        return PortalServiceRequestResource::make($record)->response();
    }

    /**
     * @return array{id: int, name: string, street: string|null, postal_code: string|null, city: string|null, country: string|null}
     */
    private function sitePayload(ServiceSite $site): array
    {
        return [
            'id' => $site->id,
            'name' => $site->name,
            'street' => $site->street,
            'postal_code' => $site->postal_code,
            'city' => $site->city,
            'country' => $site->country,
        ];
    }
}
