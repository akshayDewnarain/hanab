<?php

namespace Tests\Feature\FieldService;

use Carbon\CarbonInterface;
use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_read_work_orders(): void
    {
        $this->getJson('/api/v1/work-orders')->assertUnauthorized();
    }

    public function test_a_colleague_without_permission_cannot_manage_work_orders(): void
    {
        $this->actingAsColleague();

        $this->getJson('/api/v1/work-orders')->assertForbidden();
        $this->postJson('/api/v1/work-orders', [])->assertForbidden();
    }

    public function test_a_work_order_can_be_created_numbered_filtered_and_kept_on_one_customer_site(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Noord');
        $other = $this->customer('Zuid');
        $site = $this->site($customer['id'], 'Utrecht');
        $foreign = $this->site($other['id'], 'Rotterdam');

        $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $foreign['id']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_site_id']);

        $created = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Onderhoud installatie',
            'priority' => 'high',
        ]))->assertSuccessful()->json('data');

        $this->assertMatchesRegularExpression('/^WO-\d{4}-\d{6}$/', $created['number']);
        $this->assertSame('draft', $created['status']);
        $this->assertSame('Noord', $created['customer_name']);
        $this->assertSame('Utrecht', $created['site_name']);

        $second = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data.number');
        $this->assertNotSame($created['number'], $second);

        $this->getJson('/api/v1/work-orders?filter[status]=draft&filter[priority]=high&filter[customer_id]='.$customer['id'].'&search=Onderhoud')
            ->assertSuccessful()
            ->assertJsonPath('data.0.id', $created['id']);

        $this->putJson('/api/v1/work-orders/'.$created['id'], $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Onderhoud bijgewerkt',
        ]))->assertSuccessful()->assertJsonPath('data.title', 'Onderhoud bijgewerkt');

        $this->postJson('/api/v1/work-orders/'.$created['id'].'/status', ['status' => 'completed'])
            ->assertUnprocessable();
        $this->postJson('/api/v1/work-orders/'.$created['id'].'/status', ['status' => 'completed', 'resolution' => 'Klaar'])
            ->assertUnprocessable();
    }

    public function test_numbers_are_allocated_in_order(): void
    {
        $first = WorkOrderNumber::next();
        $second = WorkOrderNumber::next();

        $this->assertSame(1, (int) substr($first, -6));
        $this->assertSame((int) substr($first, -6) + 1, (int) substr($second, -6));
    }

    public function test_the_operational_lifecycle_keeps_visits_employees_tasks_and_materials_together(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $employee = $this->employee('Ada', 'Jansen');
        $second = $this->employee('Bram', 'Vos');
        $inactive = $this->employee('Cees', 'Smit', false);
        $admin->employee_id = $employee->id;
        $admin->save();

        $customer = $this->customer('Haven');
        $site = $this->site($customer['id'], 'Amsterdam');
        $orderId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Storing pomp',
        ]))->assertSuccessful()->json('data.id');

        $order = $this->postJson("/api/v1/work-orders/{$orderId}/visits", [
            'planned_start' => '2026-12-20 08:00:00',
            'planned_end' => '2026-12-20 07:00:00',
        ])->assertUnprocessable();
        $this->assertNotEmpty($order->json('errors') ?? $order->json('message'));

        $withVisit = $this->postJson("/api/v1/work-orders/{$orderId}/visits", [
            'planned_start' => '2026-12-20 08:00:00',
            'planned_end' => '2026-12-20 12:00:00',
            'notes' => 'Eerste opname',
        ])->assertSuccessful()->json('data');
        $visitId = $withVisit['visits'][0]['id'];

        $this->postJson("/api/v1/work-orders/{$orderId}/visits", [
            'planned_start' => '2026-12-22 09:00:00',
            'planned_end' => '2026-12-22 11:00:00',
        ])->assertSuccessful();

        $rescheduled = $this->putJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}", [
            'planned_start' => '2026-12-21 08:00:00',
            'planned_end' => '2026-12-21 12:00:00',
        ])->assertSuccessful()->json('data.visits.0.planned_start');
        $this->assertStringContainsString('2026-12-21', (string) $rescheduled);

        $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/assignments", [
            'employee_id' => $inactive->id,
            'role' => 'technician',
        ])->assertUnprocessable()->assertJsonValidationErrors(['employee_id']);

        $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/assignments", [
            'employee_id' => $employee->id,
            'role' => 'lead',
        ])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/assignments", [
            'employee_id' => $second->id,
            'role' => 'assistant',
        ])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/assignments", [
            'employee_id' => $employee->id,
            'role' => 'technician',
        ])->assertUnprocessable()->assertJsonValidationErrors(['employee_id']);

        $assigned = $this->getJson("/api/v1/work-orders/{$orderId}")->assertSuccessful()->json('data');
        $this->assertCount(2, collect($assigned['visits'][0]['assignments'])->whereNull('removed_at'));

        $this->postJson("/api/v1/work-orders/{$orderId}/tasks", ['title' => 'Inspecteer installatie', 'sort_order' => 1])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$orderId}/tasks", ['title' => 'Vervang onderdeel', 'sort_order' => 2])->assertSuccessful();
        $tasks = $this->getJson("/api/v1/work-orders/{$orderId}")->json('data.tasks');
        $this->assertSame(['Inspecteer installatie', 'Vervang onderdeel'], array_column($tasks, 'title'));

        $completedTask = $this->postJson("/api/v1/work-orders/{$orderId}/tasks/{$tasks[0]['id']}/complete")
            ->assertSuccessful()
            ->json('data.tasks.0');
        $this->assertSame('completed', $completedTask['status']);
        $this->assertSame($employee->id, $completedTask['completed_by']);
        $this->assertNotNull($completedTask['completed_at']);

        $this->postJson("/api/v1/work-orders/{$orderId}/materials", [
            'name' => 'Pompafdichting',
            'unit' => 'stuks',
            'planned_quantity' => 2,
            'used_quantity' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['used_quantity']);

        $this->postJson("/api/v1/work-orders/{$orderId}/materials", [
            'name' => 'Pompafdichting',
            'unit' => 'stuks',
            'planned_quantity' => 2,
            'used_quantity' => 0,
        ])->assertSuccessful();
        $materialId = $this->getJson("/api/v1/work-orders/{$orderId}")->json('data.materials.0.id');
        $this->putJson("/api/v1/work-orders/{$orderId}/materials/{$materialId}", [
            'used_quantity' => 1,
        ])->assertSuccessful()->assertJsonPath('data.materials.0.used_quantity', '1.00');

        $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/status", [
            'status' => 'in_progress',
        ])->assertSuccessful()->assertJsonPath('data.status', 'in_progress');

        $afterVisit = $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/status", [
            'status' => 'completed',
            'completion_notes' => 'Onderdeel geplaatst',
        ])->assertSuccessful()->json('data');
        $this->assertSame('in_progress', $afterVisit['status']);
        $this->assertSame('completed', $afterVisit['visits'][0]['status']);
        $this->assertNotNull($afterVisit['visits'][0]['actual_end']);

        $this->postJson("/api/v1/work-orders/{$orderId}/status", [
            'status' => 'completed',
            'resolution' => 'Pomp draait weer.',
        ])->assertSuccessful()->assertJsonPath('data.status', 'completed');

        $siteModel = ServiceSite::query()->findOrFail($site['id']);
        $siteModel->name = 'Gewijzigde locatie';
        $siteModel->save();

        $closed = $this->getJson("/api/v1/work-orders/{$orderId}")->assertSuccessful()->json('data');
        $this->assertSame('Amsterdam', $closed['site_name']);
        $this->assertSame('Pomp draait weer.', $closed['resolution']);
        $this->assertSame('completed', $closed['visits'][0]['status']);
        $this->assertSame('scheduled', $closed['visits'][1]['status']);
        $this->putJson("/api/v1/work-orders/{$orderId}", $this->orderPayload($customer['id'], $site['id']))
            ->assertUnprocessable();

        $events = collect($this->getJson("/api/v1/work-orders/{$orderId}/activity")->assertSuccessful()->json('data'))
            ->pluck('event');
        foreach (['created', 'visit_scheduled', 'visit_rescheduled', 'employee_assigned', 'task_completed', 'material_added', 'visit_completed', 'completed'] as $event) {
            $this->assertTrue($events->contains($event), $event);
        }
        $this->assertSame(1, Activity::query()
            ->where('subject_type', WorkOrder::class)
            ->where('subject_id', $orderId)
            ->where('event', 'created')
            ->count());
    }

    public function test_attachments_are_authorized_and_limited_to_allowed_files(): void
    {
        Storage::fake('local');
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Bijlage');
        $site = $this->site($customer['id'], 'Leiden');
        $orderId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data.id');

        $this->postJson("/api/v1/work-orders/{$orderId}/attachments", [
            'file' => UploadedFile::fake()->create('note.html', 10, 'text/html'),
        ])->assertUnprocessable();

        $stored = $this->postJson("/api/v1/work-orders/{$orderId}/attachments", [
            'file' => UploadedFile::fake()->create('rapport.pdf', 20, 'application/pdf'),
        ])->assertSuccessful()->json('data.attachments.0');

        $this->get("/api/v1/work-orders/{$orderId}/attachments/{$stored['id']}")->assertSuccessful();

        $this->actingAsColleague();
        $this->get("/api/v1/work-orders/{$orderId}/attachments/{$stored['id']}")->assertForbidden();
    }

    public function test_attachments_round_trip_and_freeze_when_the_work_order_closes(): void
    {
        Storage::fake('local');
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Archiefbijlage');
        $site = $this->site($customer['id'], 'Haarlem');
        $orderId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data.id');

        $photo = UploadedFile::fake()->image('installatie.jpg', 40, 30);
        $photoBytes = file_get_contents($photo->getPathname());
        $pdf = "%PDF-1.4\nHanab rapport\n%%EOF";
        $uploadedPhoto = $this->postJson("/api/v1/work-orders/{$orderId}/attachments", [
            'file' => $photo,
        ])->assertSuccessful()->json('data.attachments.0');
        $uploadedPdf = $this->postJson("/api/v1/work-orders/{$orderId}/attachments", [
            'file' => UploadedFile::fake()->createWithContent('rapport.pdf', $pdf),
        ])->assertSuccessful()->json('data.attachments.1');

        $this->assertArrayNotHasKey('url', $uploadedPhoto);
        $order = WorkOrder::query()->findOrFail($orderId);
        $storedPhoto = $order->getMedia('attachments')->firstWhere('id', $uploadedPhoto['id']);
        $storedPdf = $order->getMedia('attachments')->firstWhere('id', $uploadedPdf['id']);
        $this->assertSame('local', $storedPhoto?->disk);
        $this->assertSame('local', $storedPdf?->disk);
        $this->assertSame($photoBytes, Storage::disk('local')->get($storedPhoto->getPathRelativeToRoot()));
        $this->assertSame($pdf, Storage::disk('local')->get($storedPdf->getPathRelativeToRoot()));
        $this->assertSame($pdf, $this->get("/api/v1/work-orders/{$orderId}/attachments/{$uploadedPdf['id']}")->assertSuccessful()->streamedContent());

        $this->postJson("/api/v1/work-orders/{$orderId}/attachments", [
            'file' => UploadedFile::fake()->create('pagina.html', 4, 'text/html'),
        ])->assertUnprocessable();
        $this->postJson("/api/v1/work-orders/{$orderId}/attachments", [
            'file' => UploadedFile::fake()->create('tekening.svg', 4, 'image/svg+xml'),
        ])->assertUnprocessable();
        $this->postJson("/api/v1/work-orders/{$orderId}/attachments", [
            'file' => UploadedFile::fake()->create('script.pdf', 4, 'text/javascript'),
        ])->assertUnprocessable();
        $this->postJson("/api/v1/work-orders/{$orderId}/attachments", [
            'file' => UploadedFile::fake()->create('groot.pdf', 10241, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors(['file']);

        $this->deleteJson("/api/v1/work-orders/{$orderId}/attachments/{$uploadedPhoto['id']}")->assertSuccessful();
        $remaining = $this->getJson("/api/v1/work-orders/{$orderId}")->assertSuccessful()->json('data.attachments');
        $this->assertCount(1, $remaining);
        $this->assertSame($uploadedPdf['id'], $remaining[0]['id']);

        $this->postJson("/api/v1/work-orders/{$orderId}/status", ['status' => 'in_progress'])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$orderId}/status", [
            'status' => 'completed',
            'resolution' => 'Rapport opgeslagen.',
        ])->assertSuccessful();

        $this->postJson("/api/v1/work-orders/{$orderId}/attachments", [
            'file' => UploadedFile::fake()->create('later.pdf', 8, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors(['work_order']);
        $this->deleteJson("/api/v1/work-orders/{$orderId}/attachments/{$uploadedPdf['id']}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['work_order']);
        $this->assertSame($pdf, $this->get("/api/v1/work-orders/{$orderId}/attachments/{$uploadedPdf['id']}")->assertSuccessful()->streamedContent());

        $this->postJson("/api/v1/work-orders/{$orderId}/status", ['status' => 'cancelled'])->assertUnprocessable();
    }

    public function test_visit_instants_stay_stable_across_standard_time_and_daylight_saving(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Tijd');
        $site = $this->site($customer['id'], 'Zwolle');
        $orderId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data.id');

        $cases = [
            'standard time' => ['2026-01-15T09:00:00Z', '2026-01-15T11:00:00Z'],
            'daylight saving' => ['2026-07-15T08:00:00Z', '2026-07-15T12:00:00Z'],
            'before spring forward' => ['2026-03-29T00:30:00Z', '2026-03-29T01:00:00Z'],
            'after spring forward' => ['2026-03-29T01:30:00Z', '2026-03-29T03:00:00Z'],
            'before fall back' => ['2026-10-25T00:30:00Z', '2026-10-25T01:00:00Z'],
            'after fall back' => ['2026-10-25T01:30:00Z', '2026-10-25T03:00:00Z'],
        ];

        $knownVisitIds = [];
        foreach ($cases as [$start, $end]) {
            $visit = $this->postJson("/api/v1/work-orders/{$orderId}/visits", [
                'planned_start' => $start,
                'planned_end' => $end,
            ])->assertSuccessful()->json('data.visits');
            $created = collect($visit)->first(fn (array $row): bool => ! in_array($row['id'], $knownVisitIds, true));
            $knownVisitIds[] = $created['id'];
            $this->assertSameInstant($start, $created['planned_start']);
            $this->assertSameInstant($end, $created['planned_end']);

            $edited = $this->putJson("/api/v1/work-orders/{$orderId}/visits/{$created['id']}", [
                'planned_start' => $created['planned_start'],
                'planned_end' => $created['planned_end'],
            ])->assertSuccessful()->json('data.visits');
            $saved = collect($edited)->firstWhere('id', $created['id']);
            $this->assertSameInstant($start, $saved['planned_start']);
            $this->assertSameInstant($end, $saved['planned_end']);
        }

        $this->postJson("/api/v1/work-orders/{$orderId}/visits", [
            'planned_start' => '2026-07-15T10:00:00Z',
            'planned_end' => '2026-07-15T09:00:00Z',
        ])->assertUnprocessable();

        $visitId = $this->getJson("/api/v1/work-orders/{$orderId}")->json('data.visits.0.id');
        $this->putJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}", [
            'actual_start' => '2026-01-15T10:00:00Z',
            'actual_end' => '2026-01-15T09:00:00Z',
        ])->assertUnprocessable();
        $actual = $this->putJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}", [
            'actual_start' => '2026-01-15T09:15:00Z',
            'actual_end' => '2026-01-15T10:45:00Z',
        ])->assertSuccessful()->json('data.visits.0');
        $this->assertSameInstant('2026-01-15T09:15:00Z', $actual['actual_start']);
        $this->assertSameInstant('2026-01-15T10:45:00Z', $actual['actual_end']);
        $this->assertSameInstant('2026-01-15T09:00:00Z', $actual['planned_start']);
    }

    public function test_an_omitted_source_stays_internal_and_a_chosen_source_is_stored(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Bron');
        $site = $this->site($customer['id'], 'Groningen');
        $payload = $this->orderPayload($customer['id'], $site['id']);
        unset($payload['source']);

        $this->postJson('/api/v1/work-orders', $payload)
            ->assertSuccessful()
            ->assertJsonPath('data.source', 'internal');

        $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'source' => 'email',
        ]))->assertSuccessful()->assertJsonPath('data.source', 'email');
    }

    public function test_capabilities_are_enforced_for_users_who_are_not_super_admins(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Rechten');
        $site = $this->site($customer['id'], 'Maastricht');
        $orderId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data.id');
        Storage::fake('local');
        $mediaId = $this->postJson("/api/v1/work-orders/{$orderId}/attachments", [
            'file' => UploadedFile::fake()->create('inzage.txt', 2, 'text/plain'),
        ])->assertSuccessful()->json('data.attachments.0.id');
        $active = $this->employee('Daan', 'Kuiper');
        $inactive = $this->employee('Eva', 'Mulder', false);

        $this->actingAsWith(['view work_orders']);
        $this->getJson("/api/v1/work-orders/{$orderId}")->assertSuccessful();
        $this->get("/api/v1/work-orders/{$orderId}/attachments/{$mediaId}")->assertSuccessful();
        $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))->assertForbidden();
        $this->putJson("/api/v1/work-orders/{$orderId}", $this->orderPayload($customer['id'], $site['id']))->assertForbidden();
        $this->postJson("/api/v1/work-orders/{$orderId}/attachments", [
            'file' => UploadedFile::fake()->create('extra.txt', 2, 'text/plain'),
        ])->assertForbidden();
        $this->deleteJson("/api/v1/work-orders/{$orderId}/attachments/{$mediaId}")->assertForbidden();
        $this->postJson("/api/v1/work-orders/{$orderId}/visits", [
            'planned_start' => '2026-08-01T08:00:00Z',
            'planned_end' => '2026-08-01T10:00:00Z',
        ])->assertForbidden();
        $this->postJson("/api/v1/work-orders/{$orderId}/status", ['status' => 'planned'])->assertForbidden();

        $this->actingAsWith(['view work_orders', 'create work_orders', 'update work_orders', 'create customers', 'create service_sites']);
        $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))->assertSuccessful();
        $this->putJson("/api/v1/work-orders/{$orderId}", $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Titel gecorrigeerd',
        ]))->assertSuccessful()->assertJsonPath('data.title', 'Titel gecorrigeerd');
        $this->postJson("/api/v1/work-orders/{$orderId}/status", ['status' => 'on_hold'])->assertUnprocessable();
        $this->postJson("/api/v1/work-orders/{$orderId}/status", ['status' => 'planned'])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$orderId}/status", [
            'status' => 'completed',
            'resolution' => 'Nog niet.',
        ])->assertForbidden();
        $this->postJson("/api/v1/work-orders/{$orderId}/visits", [
            'planned_start' => '2026-08-01T08:00:00Z',
            'planned_end' => '2026-08-01T10:00:00Z',
        ])->assertForbidden();

        $this->actingAsWith(['manage work order visits']);
        $visitId = $this->postJson("/api/v1/work-orders/{$orderId}/visits", [
            'planned_start' => '2026-08-01T08:00:00Z',
            'planned_end' => '2026-08-01T10:00:00Z',
        ])->assertSuccessful()->json('data.visits.0.id');
        $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/assignments", [
            'employee_id' => $active->id,
            'role' => 'technician',
        ])->assertForbidden();

        $this->actingAsWith(['assign work order employees']);
        $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/assignments", [
            'employee_id' => $inactive->id,
            'role' => 'technician',
        ])->assertUnprocessable()->assertJsonValidationErrors(['employee_id']);
        $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/assignments", [
            'employee_id' => $active->id,
            'role' => 'lead',
        ])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/assignments", [
            'employee_id' => $active->id,
            'role' => 'technician',
        ])->assertUnprocessable()->assertJsonValidationErrors(['employee_id']);

        $this->actingAsSuperAdmin();
        $this->deleteJson("/api/v1/customers/{$customer['id']}")->assertStatus(409);
        $this->deleteJson("/api/v1/service-sites/{$site['id']}")->assertStatus(409);
    }

    public function test_terminal_orders_and_empty_planning_keep_the_current_rules(): void
    {
        Storage::fake('local');
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Levenscyclus');
        $other = $this->customer('Andere');
        $site = $this->site($customer['id'], 'Gouda');
        $foreign = $this->site($other['id'], 'Ede');

        $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $foreign['id']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.service_site_id.0', 'The service site does not belong to the selected customer.');

        $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'requested_date' => '2026-12-24',
            'due_date' => '2026-12-18',
        ]))->assertUnprocessable()
            ->assertJsonPath('errors.due_date.0', 'The due date must be on or after the requested date.');

        $orderId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Leeg gepland',
        ]))->assertSuccessful()->json('data.id');
        $this->assertSame([], $this->getJson("/api/v1/work-orders/{$orderId}")->json('data.visits'));

        $this->postJson("/api/v1/work-orders/{$orderId}/visits", [
            'planned_start' => '2026-08-01 10:00:00',
            'planned_end' => '2026-08-01 09:00:00',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.planned_end.0', 'The end must be on or after the start.');

        $this->postJson("/api/v1/work-orders/{$orderId}/status", ['status' => 'in_progress'])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$orderId}/status", ['status' => 'completed'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.resolution.0', 'Describe how the work was completed.');

        $cancelledId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Geannuleerd dossier',
        ]))->assertSuccessful()->json('data.id');
        $pdf = "%PDF-1.4\nGeannuleerd\n%%EOF";
        $attachmentId = $this->postJson("/api/v1/work-orders/{$cancelledId}/attachments", [
            'file' => UploadedFile::fake()->createWithContent('annulering.pdf', $pdf),
        ])->assertSuccessful()->json('data.attachments.0.id');

        $this->postJson("/api/v1/work-orders/{$cancelledId}/status", ['status' => 'cancelled'])->assertSuccessful();
        $cancelled = $this->getJson("/api/v1/work-orders/{$cancelledId}")->assertSuccessful()->json('data');
        $this->assertSame('cancelled', $cancelled['status']);
        $this->assertSame([], $cancelled['allowed_transitions']);
        $this->putJson("/api/v1/work-orders/{$cancelledId}", $this->orderPayload($customer['id'], $site['id']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['work_order']);
        $this->postJson("/api/v1/work-orders/{$cancelledId}/status", ['status' => 'planned'])->assertUnprocessable();
        $this->postJson("/api/v1/work-orders/{$cancelledId}/attachments", [
            'file' => UploadedFile::fake()->create('later.pdf', 8, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors(['work_order']);
        $this->deleteJson("/api/v1/work-orders/{$cancelledId}/attachments/{$attachmentId}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['work_order']);
        $this->assertSame($pdf, $this->get("/api/v1/work-orders/{$cancelledId}/attachments/{$attachmentId}")->assertSuccessful()->streamedContent());
    }

    public function test_only_a_draft_can_be_deleted_and_history_is_not_rewritten(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Archief');
        $site = $this->site($customer['id'], 'Delft');
        $orderId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->json('data.id');
        $this->postJson("/api/v1/work-orders/{$orderId}/status", ['status' => 'planned'])->assertSuccessful();
        $this->deleteJson("/api/v1/work-orders/{$orderId}")->assertUnprocessable();
        $this->assertNotNull(WorkOrder::query()->find($orderId));
        $this->assertNotNull(Activity::query()->where('subject_id', $orderId)->where('event', 'created')->first());
    }

    /**
     * @return array<string, mixed>
     */
    private function customer(string $name): array
    {
        return $this->postJson('/api/v1/customers', [
            'name' => $name,
            'reference' => 'REF-'.$name,
            'email' => strtolower($name).'@example.test',
            'phone' => '0101234567',
            'is_active' => true,
        ])->assertSuccessful()->json('data');
    }

    /**
     * @return array<string, mixed>
     */
    private function site(int $customerId, string $city): array
    {
        return $this->postJson('/api/v1/service-sites', [
            'customer_id' => $customerId,
            'name' => $city,
            'street' => 'Havenweg 1',
            'postal_code' => '1234AB',
            'city' => $city,
            'country' => 'NL',
            'instructions' => 'Meld je bij de receptie.',
            'is_active' => true,
        ])->assertSuccessful()->json('data');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function orderPayload(int $customerId, int $siteId, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Servicebezoek',
            'description' => 'Controle van de installatie.',
            'customer_id' => $customerId,
            'service_site_id' => $siteId,
            'contact_name' => 'Kim Bakker',
            'contact_email' => 'kim@example.test',
            'customer_reference' => 'PO-100',
            'type' => 'maintenance',
            'priority' => 'normal',
            'source' => 'phone',
            'requested_date' => '2026-12-18',
            'due_date' => '2026-12-24',
        ], $overrides);
    }

    private function employee(string $first, string $last, bool $active = true): Employee
    {
        $location = EmployeeLocation::factory()->create(['is_active' => true]);
        $role = EmployeeRole::factory()->create(['is_active' => true]);

        return Employee::factory()->create([
            'employee_role_id' => $role->id,
            'employee_location_id' => $location->id,
            'first_name' => $first,
            'last_name' => $last,
            'is_active' => $active,
        ]);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function actingAsWith(array $permissions): User
    {
        $user = User::factory()->create();
        $permissions[] = 'access field service';
        foreach (array_unique($permissions) as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($user);

        return $user;
    }

    private function assertSameInstant(string $expected, mixed $actual): void
    {
        $this->assertInstanceOf(CarbonInterface::class, $parsed = Carbon::parse((string) $actual));
        $this->assertSame(Carbon::parse($expected)->utc()->getTimestamp(), $parsed->utc()->getTimestamp());
    }
}
