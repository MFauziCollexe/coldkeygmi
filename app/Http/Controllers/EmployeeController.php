<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Position;
use App\Http\Controllers\Concerns\RemembersIndexUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmployeeController extends Controller
{
    use RemembersIndexUrl;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->rememberIndexUrl($request, 'employees');

        $search = $request->search;
        $status = $request->input('status');
        
        $employees = Employee::query()
            ->select([
                'id', 'user_id', 'department_id', 'position_id', 'reports_to', 'nik',
                'name', 'alias_name', 'employment_status', 'work_group', 'join_date',
            ])
            ->with([
                'user:id,name,department_id,position_id',
                'user.department:id,name',
                'user.position:id,name',
                'department:id,name',
                'position:id,name',
                'supervisor:id,name,alias_name',
            ])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'user' => $employee->user ? [
                    'name' => $employee->user->name,
                    'department' => $employee->user->department ? [
                        'name' => $employee->user->department->name,
                    ] : null,
                    'position' => $employee->user->position ? [
                        'name' => $employee->user->position->name,
                    ] : null,
                ] : null,
                'department' => $employee->department ? [
                    'name' => $employee->department->name,
                ] : null,
                'position' => $employee->position ? [
                    'name' => $employee->position->name,
                ] : null,
                'supervisor' => $employee->supervisor ? [
                    'name' => $employee->supervisor->name,
                    'alias_name' => $employee->supervisor->alias_name,
                ] : null,
                'nik' => $employee->nik,
                'name' => $employee->name,
                'alias_name' => $employee->alias_name,
                'employment_status' => $employee->employment_status,
                'work_group' => $employee->work_group,
                'join_date' => $employee->join_date,
            ])
            ->values();

        return Inertia::render('MasterData/Employee/Index', [
            'employees' => $employees,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $departments = Department::orderBy('name')->get();
        $positions = Position::with('department:id,name,code')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'department_id']);
        
        // Only offer accounts that are not already linked to an employee.
        $availableUsers = User::whereDoesntHave('employee')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'account', 'department_id', 'position_id']);

        return Inertia::render('MasterData/Employee/Create', [
            'departments' => $departments,
            'positions' => $positions,
            'availableUsers' => $availableUsers,
            'employeeList' => Employee::orderBy('name')->get(['id', 'name', 'nik', 'alias_name']),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->normalizeFaceReferenceDescriptor($request);

        // Ensure optional select inputs don't fail `exists` validation when sent as empty strings.
        $request->merge([
            'user_id' => $request->input('user_id') ?: null,
            'department_id' => $request->input('department_id') ?: null,
            'position_id' => $request->input('position_id') ?: null,
            'reports_to' => $request->input('reports_to') ?: null,
            'face_reference_photo_data' => $request->input('face_reference_photo_data') ?: null,
            'face_reference_descriptor' => ($request->hasFile('face_reference_photo') || $request->filled('face_reference_photo_data'))
                ? $request->input('face_reference_descriptor')
                : null,
        ]);

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id|unique:employees,user_id',
            'department_id' => 'nullable|exists:departments,id',
            'position_id' => 'nullable|exists:positions,id',
            'reports_to' => 'nullable|exists:employees,id',
            'nik' => 'nullable|string|max:255|unique:employees,nik',
            'alias_name' => 'nullable|string|max:255',
            'work_group' => 'nullable|in:office,operational',
            'join_date' => 'nullable|date',
            'phone' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'birth_date' => 'nullable|date',
            'birth_place' => 'nullable|string|max:255',
            'gender' => 'nullable|in:male,female',
            'religion' => 'nullable|string|max:255',
            'marital_status' => 'nullable|string|max:255',
            'education' => 'nullable|string|max:255',
            'face_reference_photo' => 'nullable|image|max:5120',
            'face_reference_photo_data' => 'nullable|string',
            'face_reference_descriptor' => 'nullable|required_with:face_reference_photo,face_reference_photo_data|array|size:128',
            'face_reference_descriptor.*' => 'numeric',
        ]);

        if ($request->hasFile('face_reference_photo')) {
            $validated['face_reference_photo_path'] = $this->storeFaceReferenceUpload(
                $request->file('face_reference_photo'),
                $validated['nik'] ?? $validated['user_id'] ?? Str::random(8),
            );
            $validated['face_reference_descriptor'] = json_encode($validated['face_reference_descriptor'] ?? []);
        } elseif (!empty($validated['face_reference_photo_data'])) {
            $validated['face_reference_photo_path'] = $this->storeFaceReferenceData(
                $validated['face_reference_photo_data'],
                $validated['nik'] ?? $validated['user_id'] ?? Str::random(8),
            );
            $validated['face_reference_descriptor'] = json_encode($validated['face_reference_descriptor'] ?? []);
        }

        unset($validated['face_reference_photo'], $validated['face_reference_photo_data']);

        DB::transaction(function () use ($validated) {
            Employee::create($validated);
            User::whereKey((int) $validated['user_id'])->update([
                'department_id' => $validated['department_id'] ?? null,
                'position_id' => $validated['position_id'] ?? null,
            ]);
        });

        return $this->redirectToRememberedIndex($request, 'employees', 'employees.index')
            ->with('message', [
                'type' => 'success',
                'text' => 'Employee created successfully.',
            ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Employee $employee)
    {
        $departments = Department::orderBy('name')->get();
        $positions = Position::with('department:id,name,code')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'department_id']);

        // Load user relation
        $employee->load(['user', 'user.department', 'user.position', 'supervisor']);

        // Get available users (current user + users without employee records)
        $availableUsers = User::whereDoesntHave('employee')
            ->orWhere('id', $employee->user_id)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'account', 'department_id', 'position_id']);

        return Inertia::render('MasterData/Employee/Edit', [
            'employee' => [
                ...$employee->toArray(),
                'face_reference_photo_url' => $employee->face_reference_photo_path
                    ? route('employees.face-reference-photo', $employee)
                    : null,
                'face_reference_ready' => !empty($employee->face_reference_photo_path)
                    && !empty($employee->face_reference_descriptor),
            ],
            'departments' => $departments,
            'positions' => $positions,
            'availableUsers' => $availableUsers,
            'employeeList' => Employee::where('id', '!=', $employee->id)
                ->orderBy('name')->get(['id', 'name', 'nik', 'alias_name']),
        ]);
    }

    public function faceReferencePhoto(Employee $employee)
    {
        $path = $employee->face_reference_photo_path;

        if (!$path || !Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Employee $employee)
    {
        $this->normalizeFaceReferenceDescriptor($request);

        // Ensure optional select inputs don't fail `exists` validation when sent as empty strings.
        $request->merge([
            'user_id' => $request->input('user_id') ?: null,
            'department_id' => $request->input('department_id') ?: null,
            'position_id' => $request->input('position_id') ?: null,
            'reports_to' => $request->input('reports_to') ?: null,
            'face_reference_photo_data' => $request->input('face_reference_photo_data') ?: null,
            'face_reference_descriptor' => ($request->hasFile('face_reference_photo')
                || $request->filled('face_reference_photo_data')
                || ($employee->face_reference_photo_path && !empty($request->input('face_reference_descriptor'))))
                ? $request->input('face_reference_descriptor')
                : null,
        ]);

        $userIdRules = [
            'nullable',
            'exists:users,id',
            \Illuminate\Validation\Rule::unique('employees', 'user_id')->ignore($employee->id),
        ];
        if ($employee->employment_status !== 'resigned') {
            array_unshift($userIdRules, 'required');
        }

        $validator = Validator::make($request->all(), [
            'user_id' => $userIdRules,
            'department_id' => 'nullable|exists:departments,id',
            'position_id' => 'nullable|exists:positions,id',
            'reports_to' => 'nullable|exists:employees,id',
            'nik' => 'nullable|string|max:255|unique:employees,nik,' . $employee->id,
            'alias_name' => 'nullable|string|max:255',
            'work_group' => 'nullable|in:office,operational',
            'join_date' => 'nullable|date',
            'phone' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'birth_date' => 'nullable|date',
            'birth_place' => 'nullable|string|max:255',
            'gender' => 'nullable|in:male,female',
            'religion' => 'nullable|string|max:255',
            'marital_status' => 'nullable|string|max:255',
            'education' => 'nullable|string|max:255',
            'face_reference_photo' => 'nullable|image|max:5120',
            'face_reference_photo_data' => 'nullable|string',
            'face_reference_descriptor' => 'nullable|required_with:face_reference_photo,face_reference_photo_data|array|size:128',
            'face_reference_descriptor.*' => 'numeric',
            'remove_face_reference' => 'nullable|boolean',
        ]);

        $validated = $validator->validate();

        if (!empty($validated['remove_face_reference'])) {
            $this->deleteFaceReferencePhoto($employee->face_reference_photo_path);
            $validated['face_reference_photo_path'] = null;
            $validated['face_reference_descriptor'] = null;
        } elseif ($request->hasFile('face_reference_photo')) {
            $validated['face_reference_photo_path'] = $this->storeFaceReferenceUpload(
                $request->file('face_reference_photo'),
                $validated['nik'] ?? $employee->nik ?? $employee->user_id ?? Str::random(8),
                $employee->face_reference_photo_path,
            );
            $validated['face_reference_descriptor'] = json_encode($validated['face_reference_descriptor'] ?? []);
        } elseif (!empty($validated['face_reference_photo_data'])) {
            $validated['face_reference_photo_path'] = $this->storeFaceReferenceData(
                $validated['face_reference_photo_data'],
                $validated['nik'] ?? $employee->nik ?? $employee->user_id ?? Str::random(8),
                $employee->face_reference_photo_path,
            );
            $validated['face_reference_descriptor'] = json_encode($validated['face_reference_descriptor'] ?? []);
        } elseif (!empty($validated['face_reference_descriptor']) && !empty($employee->face_reference_photo_path)) {
            $validated['face_reference_descriptor'] = json_encode($validated['face_reference_descriptor']);
        }

        unset($validated['face_reference_photo'], $validated['face_reference_photo_data'], $validated['remove_face_reference']);

        $targetUserId = (int) ($validated['user_id'] ?? 0);

        DB::transaction(function () use ($employee, $validated, $targetUserId) {
            $employee->update($validated);

            if ($targetUserId > 0) {
                $departmentId = $validated['department_id'] ?? null;
                $positionId = $validated['position_id'] ?? null;
                User::whereKey($targetUserId)->update([
                    'department_id' => $departmentId,
                    'position_id' => $positionId,
                ]);
            }
        });

        return $this->redirectToRememberedIndex($request, 'employees', 'employees.index')
            ->with('message', [
                'type' => 'success',
                'text' => 'Employee updated successfully.',
            ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Employee $employee)
    {
        $employee->delete();

        return $this->redirectToRememberedIndex($request, 'employees', 'employees.index')
            ->with('message', [
                'type' => 'success',
                'text' => 'Employee deleted successfully.',
            ]);
    }

    public function resign(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'resigned_at' => 'nullable|date',
        ]);

        $resignedAt = $validated['resigned_at'] ?? now()->toDateString();

        DB::transaction(function () use ($employee, $resignedAt) {
            $employee->update([
                'employment_status' => 'resigned',
                'resigned_at' => $resignedAt,
            ]);
        });

        return $this->redirectToRememberedIndex($request, 'employees', 'employees.index')
            ->with('message', [
                'type' => 'success',
                'text' => 'Employee marked as resigned.',
            ]);
    }

    public function cancelResign(Request $request, Employee $employee)
    {
        if (! $employee->user_id) {
            return back()->withErrors([
                'user_id' => 'Tautkan Employee ke akun User sebelum mengaktifkannya kembali.',
            ]);
        }

        DB::transaction(function () use ($employee) {
            $employee->update([
                'employment_status' => 'active',
                'resigned_at' => null,
            ]);
        });

        return $this->redirectToRememberedIndex($request, 'employees', 'employees.index')
            ->with('message', [
                'type' => 'success',
                'text' => 'Resign canceled. Employee marked as active.',
            ]);
    }

    private function normalizeFaceReferenceDescriptor(Request $request): void
    {
        $descriptor = $request->input('face_reference_descriptor');

        if (is_string($descriptor) && trim($descriptor) !== '') {
            $decoded = json_decode($descriptor, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $request->merge([
                    'face_reference_descriptor' => $decoded,
                ]);
            }
        }
    }

    private function storeFaceReferenceData(string $photoData, mixed $identifier, ?string $existingPath = null): string
    {
        if (!preg_match('/^data:image\/(?P<extension>jpeg|jpg|png);base64,(?P<data>.+)$/i', $photoData, $matches)) {
            abort(422, 'Format foto referensi wajah tidak valid.');
        }

        $binary = base64_decode($matches['data'], true);
        if ($binary === false) {
            abort(422, 'Foto referensi wajah tidak dapat diproses.');
        }

        $extension = strtolower($matches['extension']) === 'png' ? 'png' : 'jpg';
        $safeIdentifier = Str::slug((string) $identifier ?: 'employee');
        $directory = 'employee-face-references';
        $filename = $safeIdentifier . '-' . now()->format('YmdHis') . '-' . Str::random(8) . '.' . $extension;
        $path = $directory . '/' . $filename;

        if ($existingPath && Storage::disk('public')->exists($existingPath)) {
            Storage::disk('public')->delete($existingPath);
        }

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    private function storeFaceReferenceUpload(\Illuminate\Http\UploadedFile $file, mixed $identifier, ?string $existingPath = null): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $extension = in_array($extension, ['jpg', 'jpeg', 'png'], true)
            ? ($extension === 'jpeg' ? 'jpg' : $extension)
            : 'jpg';

        $safeIdentifier = Str::slug((string) $identifier ?: 'employee');
        $directory = 'employee-face-references';
        $filename = $safeIdentifier . '-' . now()->format('YmdHis') . '-' . Str::random(8) . '.' . $extension;
        $path = $directory . '/' . $filename;

        if ($existingPath && Storage::disk('public')->exists($existingPath)) {
            Storage::disk('public')->delete($existingPath);
        }

        Storage::disk('public')->putFileAs($directory, $file, $filename);

        return $path;
    }

    private function deleteFaceReferencePhoto(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
