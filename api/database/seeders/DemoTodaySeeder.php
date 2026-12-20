<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\FieldService\Enums\AssignmentRole;
use Domain\FieldService\Enums\ServiceRequestChannel;
use Domain\FieldService\Enums\ServiceRequestPreferredWindow;
use Domain\FieldService\Enums\ServiceRequestStatus;
use Domain\FieldService\Enums\ServiceRequestType;
use Domain\FieldService\Enums\TaskStatus;
use Domain\FieldService\Enums\VisitStatus;
use Domain\FieldService\Enums\WorkOrderPriority;
use Domain\FieldService\Enums\WorkOrderSource;
use Domain\FieldService\Enums\WorkOrderStatus;
use Domain\FieldService\Enums\WorkOrderType;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\VisitAssignment;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\ServiceRequestNumber;
use Domain\FieldService\Support\WorkOrderNumber;
use Illuminate\Database\Seeder;

class DemoTodaySeeder extends Seeder
{
    private ?User $admin = null;

    /** @var array<string, Employee> */
    private array $employees = [];

    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $this->admin = User::query()->where('email', 'admin@hanab.test')->first();
        $this->employees = Employee::query()
            ->whereIn('employee_number', ['ORG-1401', 'ORG-1402', 'ORG-1404', 'ORG-1408'])
            ->get()
            ->keyBy('employee_number')
            ->all();

        $rijnpark = $this->site('WF02-DEMO', 'Bedrijfsgebouw Rijnpark');
        $westpoort = $this->site('WF02-DEMO', 'Kantoorgebouw Westpoort');
        $wilhelmina = $this->site('DUMMY-HAVEN', 'Kantoor Wilhelminakade');
        $lunetten = $this->site('DUMMY-DELTA', 'Verpleeghuis Lunetten');

        if ($wilhelmina instanceof ServiceSite) {
            $todayLead = $this->workOrder($wilhelmina, 'DEMO-TODAY-WO-01', [
                'title' => 'Storing luchtbehandeling Wilhelminakade',
                'description' => 'De luchtbehandeling op de tweede verdieping maakt lawaai en blaast te weinig lucht.',
                'type' => WorkOrderType::Repair,
                'priority' => WorkOrderPriority::High,
                'status' => WorkOrderStatus::Planned,
                'source' => WorkOrderSource::Phone,
            ]);
            $todayVisit = $this->visit($todayLead, $this->today(), '09:00', '12:00', VisitStatus::Scheduled, 'Aanmelden bij de receptie.');
            $this->assign($todayVisit, 'ORG-1401', AssignmentRole::Lead);
            $this->task($todayLead, 'Installatie nalopen', 1, $todayVisit);
        }

        if ($lunetten instanceof ServiceSite) {
            $unassigned = $this->workOrder($lunetten, 'DEMO-TODAY-WO-02', [
                'title' => 'Noodverlichting Lunetten controleren',
                'description' => 'Maandelijkse controle van de noodverlichting. Nog geen monteur toegewezen.',
                'type' => WorkOrderType::Inspection,
                'priority' => WorkOrderPriority::Normal,
                'status' => WorkOrderStatus::Planned,
                'source' => WorkOrderSource::Internal,
            ]);
            $this->visit($unassigned, $this->today(), '13:00', '15:00', VisitStatus::Scheduled, 'Nog toe te wijzen.');

            $active = $this->workOrder($lunetten, 'DEMO-TODAY-WO-03', [
                'title' => 'Warmtepomp Lunetten naregelen',
                'description' => 'De afdeling blijft te koud na de eerdere storingsmelding.',
                'type' => WorkOrderType::Repair,
                'priority' => WorkOrderPriority::High,
                'status' => WorkOrderStatus::InProgress,
                'source' => WorkOrderSource::Email,
            ]);
            $activeVisit = $this->visit($active, $this->today(), '08:00', '11:30', VisitStatus::InProgress, 'Technische dienst is aanwezig.', $this->today().' 08:10');
            $this->assign($activeVisit, 'ORG-1402', AssignmentRole::Lead, true);
            $this->task($active, 'Storingscode uitlezen', 1, $activeVisit, true);
        }

        if ($rijnpark instanceof ServiceSite) {
            $tomorrow = $this->workOrder($rijnpark, 'DEMO-TODAY-WO-04', [
                'title' => 'Onderhoud luchtgordijn Rijnpark',
                'description' => 'Periodiek onderhoud van het luchtgordijn bij de hoofdingang.',
                'type' => WorkOrderType::Maintenance,
                'priority' => WorkOrderPriority::Normal,
                'status' => WorkOrderStatus::Planned,
                'source' => WorkOrderSource::Internal,
            ]);
            $tomorrowVisit = $this->visit($tomorrow, $this->day(1), '10:00', '13:00', VisitStatus::Scheduled);
            $this->assign($tomorrowVisit, 'ORG-1401', AssignmentRole::Lead);
            $this->assign($tomorrowVisit, 'ORG-1404', AssignmentRole::Assistant);

            $this->maintenance($rijnpark, 'DEMO-TODAY-PM-01', 'Periodiek onderhoud Rijnpark', $this->day(2));
        }

        $this->portalRequests($rijnpark, $westpoort);
    }

    private function portalRequests(?ServiceSite $rijnpark, ?ServiceSite $westpoort): void
    {
        $customer = Customer::query()->where('reference', 'WF02-DEMO')->first();
        $manager = User::query()->where('email', 'klantbeheerder@rivierenstad.example.test')->first();
        $reporter = User::query()->where('email', 'melder.westpoort@rivierenstad.example.test')->first();
        if (! $customer instanceof Customer) {
            return;
        }

        if ($rijnpark instanceof ServiceSite) {
            $this->request($rijnpark, 'Verlichting entree Rijnpark', [
                'description' => 'De verlichting in de entree werkt niet sinds vanochtend.',
                'reporter_name' => $manager?->name ?? 'Noor van Dijk',
                'reporter_email' => $manager?->email,
                'request_type' => ServiceRequestType::Fault,
                'preferred_service_date' => $this->day(1),
                'preferred_time_window' => ServiceRequestPreferredWindow::Morning,
                'status' => ServiceRequestStatus::New,
                'created_by' => $manager?->id,
            ]);

            $handled = $this->request($rijnpark, 'Vraag over toegang Rijnpark', [
                'description' => 'Kunt u toelichten hoe de storingsdienst buiten kantoortijden bereikbaar is?',
                'reporter_name' => $manager?->name ?? 'Noor van Dijk',
                'reporter_email' => $manager?->email,
                'request_type' => ServiceRequestType::General,
                'status' => ServiceRequestStatus::Handled,
                'resolution' => 'De contactroute is telefonisch toegelicht.',
                'handled_at' => now()->subDay(),
                'created_by' => $manager?->id,
            ]);
            if ($handled->customerUpdates()->doesntExist()) {
                $handled->customerUpdates()->create([
                    'message' => 'Uw vraag is beantwoord. De storingsdienst is buiten kantoortijden telefonisch bereikbaar.',
                    'created_by' => $this->admin?->id,
                ]);
            }
        }

        if ($westpoort instanceof ServiceSite) {
            $review = $this->request($westpoort, 'Onderhoud ventilatie Westpoort', [
                'description' => 'Graag het periodieke onderhoud van de ventilatie inplannen.',
                'reporter_name' => $reporter?->name ?? 'Lars Bakker',
                'reporter_email' => $reporter?->email,
                'request_type' => ServiceRequestType::Maintenance,
                'preferred_service_date' => $this->day(5),
                'preferred_time_window' => ServiceRequestPreferredWindow::Afternoon,
                'status' => ServiceRequestStatus::InReview,
                'created_by' => $reporter?->id,
            ]);
            if ($review->customerUpdates()->doesntExist()) {
                $review->customerUpdates()->create([
                    'message' => 'Uw onderhoudsverzoek is in behandeling genomen. Hanab neemt contact op over de planning.',
                    'created_by' => $this->admin?->id,
                ]);
            }
        }
    }

    private function site(string $customerReference, string $name): ?ServiceSite
    {
        $customer = Customer::query()->where('reference', $customerReference)->first();

        return $customer?->serviceSites()->where('name', $name)->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function request(ServiceSite $site, string $title, array $attributes): ServiceRequest
    {
        $existing = ServiceRequest::query()
            ->where('customer_id', $site->customer_id)
            ->where('title', $title)
            ->first();
        if ($existing instanceof ServiceRequest) {
            return $existing;
        }

        return ServiceRequest::query()->create([
            'reference' => ServiceRequestNumber::next(),
            'title' => $title,
            'description' => $attributes['description'],
            'customer_id' => $site->customer_id,
            'service_site_id' => $site->id,
            'reporter_name' => $attributes['reporter_name'],
            'reporter_email' => $attributes['reporter_email'] ?? null,
            'channel' => ServiceRequestChannel::Portal,
            'request_type' => $attributes['request_type'],
            'preferred_service_date' => $attributes['preferred_service_date'] ?? null,
            'preferred_time_window' => $attributes['preferred_time_window'] ?? null,
            'received_at' => now()->subHours(3),
            'status' => $attributes['status'],
            'resolution' => $attributes['resolution'] ?? null,
            'handled_at' => $attributes['handled_at'] ?? null,
            'created_by' => $attributes['created_by'] ?? $this->admin?->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function workOrder(ServiceSite $site, string $reference, array $attributes): WorkOrder
    {
        $existing = WorkOrder::query()->where('customer_reference', $reference)->first();
        if ($existing instanceof WorkOrder) {
            return $existing;
        }

        $workOrder = new WorkOrder;
        $workOrder->fill([
            'title' => $attributes['title'],
            'description' => $attributes['description'],
            'customer_id' => $site->customer_id,
            'service_site_id' => $site->id,
            'customer_reference' => $reference,
            'type' => $attributes['type'],
            'priority' => $attributes['priority'],
            'status' => $attributes['status'],
            'source' => $attributes['source'],
            'requested_date' => $this->today(),
            'due_date' => $this->day(2),
            'created_by' => $this->admin?->id,
        ]);
        $workOrder->number = WorkOrderNumber::next();
        $workOrder->save();
        $workOrder->rememberLocation();
        $workOrder->save();

        return $workOrder;
    }

    private function visit(
        WorkOrder $workOrder,
        string $date,
        string $start,
        string $end,
        VisitStatus $status,
        ?string $notes = null,
        ?string $actualStart = null,
    ): ServiceVisit {
        $visit = $workOrder->visits()->orderBy('id')->first();
        $plannedStart = $this->amsterdam($date, $start);
        $plannedEnd = $this->amsterdam($date, $end);

        if ($visit instanceof ServiceVisit) {
            $visit->forceFill([
                'status' => $status,
                'planned_start' => $plannedStart,
                'planned_end' => $plannedEnd,
                'actual_start' => $actualStart ? $this->amsterdamDateTime($actualStart) : $visit->actual_start,
                'notes' => $notes,
            ])->save();

            return $visit;
        }

        return $workOrder->visits()->create([
            'status' => $status,
            'planned_start' => $plannedStart,
            'planned_end' => $plannedEnd,
            'actual_start' => $actualStart ? $this->amsterdamDateTime($actualStart) : null,
            'notes' => $notes,
        ]);
    }

    private function assign(ServiceVisit $visit, string $employeeNumber, AssignmentRole $role, bool $accepted = false): void
    {
        $employee = $this->employees[$employeeNumber] ?? null;
        if (! $employee instanceof Employee) {
            return;
        }

        VisitAssignment::query()->firstOrCreate(
            [
                'service_visit_id' => $visit->id,
                'employee_id' => $employee->id,
            ],
            [
                'role' => $role,
                'assigned_at' => now(),
                'accepted_at' => $accepted ? now() : null,
            ],
        );
    }

    private function task(WorkOrder $workOrder, string $title, int $sort, ?ServiceVisit $visit = null, bool $completed = false): void
    {
        $workOrder->tasks()->firstOrCreate(
            ['title' => $title],
            [
                'service_visit_id' => $visit?->id,
                'status' => $completed ? TaskStatus::Completed : TaskStatus::Open,
                'sort_order' => $sort,
                'completed_by' => $completed ? ($this->employees['ORG-1401']->id ?? null) : null,
                'completed_at' => $completed ? now() : null,
            ],
        );
    }

    private function maintenance(ServiceSite $site, string $marker, string $title, string $plannedDate): void
    {
        PlannedMaintenance::query()->updateOrCreate(
            [
                'customer_id' => $site->customer_id,
                'title' => $title,
            ],
            [
                'service_site_id' => $site->id,
                'description' => $title,
                'planned_date' => $plannedDate,
                'notes' => '['.$marker.']',
                'created_by' => $this->admin?->id,
            ],
        );
    }

    private function today(): string
    {
        return CarbonImmutable::now('Europe/Amsterdam')->toDateString();
    }

    private function day(int $offset): string
    {
        return CarbonImmutable::now('Europe/Amsterdam')->addDays($offset)->toDateString();
    }

    private function amsterdam(string $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $date.' '.$time, 'Europe/Amsterdam')->utc();
    }

    private function amsterdamDateTime(string $value): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $value, 'Europe/Amsterdam')->utc();
    }
}
