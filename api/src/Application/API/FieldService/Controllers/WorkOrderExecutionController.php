<?php

namespace Application\API\FieldService\Controllers;

use Application\API\FieldService\Requests\WorkOrderFindingRequest;
use Application\API\FieldService\Resources\WorkOrderFindingResource;
use Application\API\FieldService\Resources\WorkOrderResource;
use Domain\Employees\Models\Employee;
use Domain\FieldService\Actions\AssignEmployeeAction;
use Domain\FieldService\Actions\CreateServiceVisitAction;
use Domain\FieldService\Actions\CreateWorkOrderFindingAction;
use Domain\FieldService\Actions\RemoveAssignmentAction;
use Domain\FieldService\Actions\SaveWorkOrderMaterialAction;
use Domain\FieldService\Actions\SaveWorkOrderTaskAction;
use Domain\FieldService\Actions\TransitionServiceVisitAction;
use Domain\FieldService\Actions\UpdateServiceVisitAction;
use Domain\FieldService\DataTransferObjects\WorkOrderFindingData;
use Domain\FieldService\Enums\AssignmentRole;
use Domain\FieldService\Enums\VisitStatus;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\VisitAssignment;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Models\WorkOrderMaterial;
use Domain\FieldService\Models\WorkOrderTask;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

class WorkOrderExecutionController
{
    public function activity(WorkOrder $workOrder): JsonResponse
    {
        WorkOrderGuard::permit('view work_orders');

        return response()->json(['data' => WorkOrderActivity::timeline($workOrder)]);
    }

    public function storeVisit(Request $request, WorkOrder $workOrder): JsonResponse
    {
        WorkOrderGuard::permit('manage work order visits');
        $validated = $request->validate([
            'planned_start' => ['required', 'date'],
            'planned_end' => ['required', 'date', 'after_or_equal:planned_start'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'planned_end.after_or_equal' => __('field_service.visit_range'),
        ]);
        CreateServiceVisitAction::make()->execute($workOrder, $validated);

        return $this->order($workOrder);
    }

    public function updateVisit(Request $request, WorkOrder $workOrder, ServiceVisit $visit): JsonResponse
    {
        WorkOrderGuard::permit('manage work order visits');
        $validated = $request->validate([
            'planned_start' => ['sometimes', 'required', 'date'],
            'planned_end' => ['sometimes', 'required', 'date'],
            'actual_start' => ['nullable', 'date'],
            'actual_end' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'completion_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $this->assertRange($validated, $visit);
        UpdateServiceVisitAction::make()->execute($workOrder, $visit, $validated);

        return $this->order($workOrder);
    }

    public function visitStatus(Request $request, WorkOrder $workOrder, ServiceVisit $visit): JsonResponse
    {
        WorkOrderGuard::permit('manage work order visits');
        $validated = $request->validate([
            'status' => ['required', Rule::enum(VisitStatus::class)],
            'completion_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        TransitionServiceVisitAction::make()->execute(
            $workOrder,
            $visit,
            VisitStatus::from($validated['status']),
            $validated['completion_notes'] ?? null,
        );

        return $this->order($workOrder);
    }

    public function assign(Request $request, WorkOrder $workOrder, ServiceVisit $visit): JsonResponse
    {
        WorkOrderGuard::permit('assign work order employees');
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'role' => ['required', Rule::enum(AssignmentRole::class)],
        ]);
        $employee = Employee::query()->findOrFail($validated['employee_id']);
        AssignEmployeeAction::make()->execute(
            $workOrder,
            $visit,
            $employee,
            AssignmentRole::from($validated['role']),
        );

        return $this->order($workOrder);
    }

    public function unassign(WorkOrder $workOrder, VisitAssignment $assignment): JsonResponse
    {
        WorkOrderGuard::permit('assign work order employees');
        RemoveAssignmentAction::make()->execute($workOrder, $assignment);

        return $this->order($workOrder);
    }

    public function accept(WorkOrder $workOrder, VisitAssignment $assignment): JsonResponse
    {
        $user = WorkOrderGuard::permit('view work_orders');
        abort_unless($assignment->employee_id === $user->employee_id, 403);
        $assignment->loadMissing('visit');
        abort_unless($assignment->visit?->work_order_id === $workOrder->id, 404);
        if ($assignment->isActive() && $assignment->accepted_at === null) {
            $assignment->accepted_at = now();
            $assignment->save();
            WorkOrderActivity::record($workOrder, 'assignment_accepted', [
                'visit_id' => $assignment->service_visit_id,
                'employee_id' => $assignment->employee_id,
            ]);
        }

        return $this->order($workOrder);
    }

    public function findings(WorkOrder $workOrder): JsonResponse
    {
        WorkOrderGuard::permit('view work_orders');
        $workOrder->load(['findings.creator', 'findings.visit']);

        return WorkOrderFindingResource::collection($workOrder->findings)->response();
    }

    public function storeFinding(WorkOrderFindingRequest $request, WorkOrder $workOrder): JsonResponse
    {
        WorkOrderGuard::permit('manage work order findings');
        CreateWorkOrderFindingAction::make()->execute(
            $workOrder,
            WorkOrderFindingData::from($request->validated()),
        );

        return $this->order($workOrder);
    }

    public function storeTask(Request $request, WorkOrder $workOrder): JsonResponse
    {
        WorkOrderGuard::permit('manage work order tasks');
        $validated = $this->taskRules($request, $workOrder, true);
        SaveWorkOrderTaskAction::make()->execute($workOrder, $validated);

        return $this->order($workOrder);
    }

    public function updateTask(Request $request, WorkOrder $workOrder, WorkOrderTask $task): JsonResponse
    {
        WorkOrderGuard::permit('manage work order tasks');
        $validated = $this->taskRules($request, $workOrder, false);
        SaveWorkOrderTaskAction::make()->execute($workOrder, $validated, $task);

        return $this->order($workOrder);
    }

    public function completeTask(WorkOrder $workOrder, WorkOrderTask $task): JsonResponse
    {
        $user = WorkOrderGuard::permit('manage work order tasks');
        SaveWorkOrderTaskAction::make()->complete($workOrder, $task, $user);

        return $this->order($workOrder);
    }

    public function destroyTask(WorkOrder $workOrder, WorkOrderTask $task): JsonResponse
    {
        WorkOrderGuard::permit('manage work order tasks');
        SaveWorkOrderTaskAction::make()->delete($workOrder, $task);

        return $this->order($workOrder);
    }

    public function storeMaterial(Request $request, WorkOrder $workOrder): JsonResponse
    {
        WorkOrderGuard::permit('manage work order materials');
        $validated = $this->materialRules($request, $workOrder, true);
        SaveWorkOrderMaterialAction::make()->execute($workOrder, $validated);

        return $this->order($workOrder);
    }

    public function updateMaterial(Request $request, WorkOrder $workOrder, WorkOrderMaterial $material): JsonResponse
    {
        WorkOrderGuard::permit('manage work order materials');
        $validated = $this->materialRules($request, $workOrder, false);
        SaveWorkOrderMaterialAction::make()->execute($workOrder, $validated, $material);

        return $this->order($workOrder);
    }

    public function destroyMaterial(WorkOrder $workOrder, WorkOrderMaterial $material): JsonResponse
    {
        WorkOrderGuard::permit('manage work order materials');
        SaveWorkOrderMaterialAction::make()->delete($workOrder, $material);

        return $this->order($workOrder);
    }

    public function storeAttachment(Request $request, WorkOrder $workOrder): JsonResponse
    {
        WorkOrderGuard::permit('update work_orders');
        WorkOrderGuard::open($workOrder);
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'service_visit_id' => ['nullable', 'integer', Rule::exists('service_visits', 'id')->where('work_order_id', $workOrder->id)],
        ]);
        $file = $validated['file'];
        $extension = strtolower($file->getClientOriginalExtension());
        $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'txt', 'doc', 'docx'];
        $mime = (string) $file->getMimeType();
        if (! in_array($extension, $allowed, true) || str_contains($mime, 'html') || str_contains($mime, 'svg') || str_contains($mime, 'javascript')) {
            throw ValidationException::withMessages([
                'file' => __('field_service.file_type'),
            ]);
        }

        $media = $workOrder->addMedia($file)
            ->usingFileName(Str::uuid()->toString().'.'.$extension)
            ->usingName(basename($file->getClientOriginalName()))
            ->withCustomProperties([
                'service_visit_id' => $validated['service_visit_id'] ?? null,
                'uploaded_by' => WorkOrderGuard::user()->id,
            ])
            ->toMediaCollection('attachments');

        WorkOrderActivity::record($workOrder, 'attachment_added', [
            'media_id' => $media->id,
            'name' => $media->name,
        ]);

        return $this->order($workOrder);
    }

    public function downloadAttachment(WorkOrder $workOrder, int $media): Response
    {
        WorkOrderGuard::permit('view work_orders');
        $file = $this->attachment($workOrder, $media);

        return $file->toResponse(request());
    }

    public function destroyAttachment(WorkOrder $workOrder, int $media): JsonResponse
    {
        WorkOrderGuard::permit('update work_orders');
        WorkOrderGuard::open($workOrder);
        $file = $this->attachment($workOrder, $media);
        $name = $file->name;
        $id = $file->id;
        $file->delete();
        WorkOrderActivity::record($workOrder, 'attachment_removed', [
            'media_id' => $id,
            'name' => $name,
        ]);

        return $this->order($workOrder);
    }

    private function order(WorkOrder $workOrder): JsonResponse
    {
        $workOrder->load([
            'customer',
            'serviceSite',
            'visits.assignments.employee',
            'tasks.completedBy',
            'materials',
            'findings.creator',
            'findings.visit',
            'serviceRequests',
            'plannedMaintenances',
        ]);

        return WorkOrderResource::make($workOrder)->response();
    }

    private function attachment(WorkOrder $workOrder, int $media): Media
    {
        $file = $workOrder->media()->whereKey($media)->where('collection_name', 'attachments')->first();
        abort_unless($file instanceof Media, 404);

        return $file;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function assertRange(array $validated, ServiceVisit $visit): void
    {
        $start = $validated['planned_start'] ?? $visit->planned_start;
        $end = $validated['planned_end'] ?? $visit->planned_end;
        if ($start && $end && strtotime((string) $end) < strtotime((string) $start)) {
            throw ValidationException::withMessages([
                'planned_end' => __('field_service.visit_range'),
            ]);
        }
        $actualStart = array_key_exists('actual_start', $validated) ? $validated['actual_start'] : $visit->actual_start;
        $actualEnd = array_key_exists('actual_end', $validated) ? $validated['actual_end'] : $visit->actual_end;
        if ($actualStart && $actualEnd && strtotime((string) $actualEnd) < strtotime((string) $actualStart)) {
            throw ValidationException::withMessages([
                'actual_end' => __('field_service.visit_range'),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function taskRules(Request $request, WorkOrder $workOrder, bool $creating): array
    {
        return $request->validate([
            'title' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'service_visit_id' => ['nullable', 'integer', Rule::exists('service_visits', 'id')->where('work_order_id', $workOrder->id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function materialRules(Request $request, WorkOrder $workOrder, bool $creating): array
    {
        return $request->validate([
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:32'],
            'planned_quantity' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'used_quantity' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'catalog_reference' => ['nullable', 'string', 'max:255'],
            'service_visit_id' => ['nullable', 'integer', Rule::exists('service_visits', 'id')->where('work_order_id', $workOrder->id)],
        ]);
    }
}
