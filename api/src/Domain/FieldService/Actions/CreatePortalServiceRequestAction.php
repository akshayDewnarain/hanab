<?php

namespace Domain\FieldService\Actions;

use Domain\Auth\Models\User;
use Domain\FieldService\DataTransferObjects\ServiceRequestData;
use Domain\FieldService\Enums\ServiceRequestChannel;
use Domain\FieldService\Enums\ServiceRequestPreferredWindow;
use Domain\FieldService\Enums\ServiceRequestType;
use Domain\FieldService\Models\CustomerMembership;
use Domain\FieldService\Models\ServiceRequest;
use Domain\Support\Actions\BaseAction;

class CreatePortalServiceRequestAction extends BaseAction
{
    /**
     * @param  array{title: string, description: string, service_site_id: int, request_type?: string|null, preferred_service_date?: string|null, preferred_time_window?: string|null, reporter_name?: string|null, reporter_email?: string|null, reporter_phone?: string|null}  $input
     */
    public function execute(CustomerMembership $membership, User $user, array $input): ServiceRequest
    {
        $reporterName = trim((string) ($input['reporter_name'] ?? ''));
        $reporterEmail = trim((string) ($input['reporter_email'] ?? ''));
        $reporterPhone = trim((string) ($input['reporter_phone'] ?? ''));

        return CreateServiceRequestAction::make()->execute(new ServiceRequestData(
            title: $input['title'],
            description: $input['description'],
            customer_id: (int) $membership->customer_id,
            reporter_name: $reporterName !== '' ? $reporterName : $user->name,
            channel: ServiceRequestChannel::Portal,
            received_at: now()->utc()->toIso8601String(),
            service_site_id: (int) $input['service_site_id'],
            reporter_email: $reporterEmail !== '' ? $reporterEmail : $user->email,
            reporter_phone: $reporterPhone !== '' ? $reporterPhone : null,
            internal_notes: null,
            request_type: ServiceRequestType::tryFrom((string) ($input['request_type'] ?? '')) ?? ServiceRequestType::Fault,
            preferred_service_date: filled($input['preferred_service_date'] ?? null) ? (string) $input['preferred_service_date'] : null,
            preferred_time_window: ServiceRequestPreferredWindow::tryFrom((string) ($input['preferred_time_window'] ?? '')),
        ));
    }
}
