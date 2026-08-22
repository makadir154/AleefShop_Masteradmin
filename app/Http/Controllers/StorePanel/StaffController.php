<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Designation;
use App\Models\StorePanel\VendorEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index()
    {
        return view('store-panel::staff.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $table = (new VendorEmployee())->getTable(); // vendor_employees

        $items = VendorEmployee::query()
            ->with(['designation:id,name'])
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('employee_code', 'like', "%{$q}%")
                        ->orWhere('f_name', 'like', "%{$q}%")
                        ->orWhere('l_name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhereHas('designation', fn ($d) => $d->where('name', 'like', "%{$q}%"));
                });
            })
            ->select("{$table}.*")
            ->addSelect([
                DB::raw("COALESCE({$table}.monthly_salary, 0) as basic_salary"),

                DB::raw("COALESCE((
                    SELECT SUM(ssi.gross_salary)
                    FROM salary_sheet_items ssi
                    WHERE ssi.staff_id = {$table}.id
                ), 0) as total_salary"),

                DB::raw("COALESCE((
                    SELECT SUM(ssi.advance_amount)
                    FROM salary_sheet_items ssi
                    WHERE ssi.staff_id = {$table}.id
                ), 0) as total_advance"),

                DB::raw("COALESCE((
                    SELECT SUM(ssi.deduction)
                    FROM salary_sheet_items ssi
                    WHERE ssi.staff_id = {$table}.id
                ), 0) as total_deduction"),

                DB::raw("COALESCE((
                    SELECT SUM(ssi.paid_amount)
                    FROM salary_sheet_items ssi
                    WHERE ssi.staff_id = {$table}.id
                ), 0) as total_paid"),

                DB::raw("COALESCE((
                    SELECT SUM(ssi.due_salary)
                    FROM salary_sheet_items ssi
                    WHERE ssi.staff_id = {$table}.id
                ), 0) as due_salary"),

                DB::raw("(
                    COALESCE((
                        SELECT SUM(ssi.gross_salary)
                        FROM salary_sheet_items ssi
                        WHERE ssi.staff_id = {$table}.id
                    ), 0)
                    -
                    COALESCE((
                        SELECT SUM(ssi.deduction)
                        FROM salary_sheet_items ssi
                        WHERE ssi.staff_id = {$table}.id
                    ), 0)
                ) as net_salary"),
            ])
            ->orderByDesc("{$table}.id")
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::staff.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::staff.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function create()
    {
        $roles = Designation::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('store-panel::staff.create', compact('roles'));
    }

    public function edit(VendorEmployee $staff)
    {
        $roles = Designation::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('store-panel::staff.edit', compact('staff', 'roles'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        return DB::transaction(function () use ($request, $data) {
            $data['employee_code'] = $this->nextEmployeeCode();

            if ($request->hasFile('photo')) {
                $data['photo_path'] = $this->savePhotoToPublic($request->file('photo'));
            }

            VendorEmployee::create($this->staffPayload($data));

            return response()->json([
                'ok' => true,
                'message' => 'Staff registered successfully.',
            ]);
        });
    }

    public function update(Request $request, VendorEmployee $staff)
    {
        $data = $this->validateData($request, $staff->id);

        return DB::transaction(function () use ($request, $data, $staff) {
            if ($request->hasFile('photo')) {
                $oldPhoto = $staff->photo_path ?: $staff->image;

                if ($oldPhoto && file_exists(public_path($oldPhoto))) {
                    @unlink(public_path($oldPhoto));
                }

                $data['photo_path'] = $this->savePhotoToPublic($request->file('photo'));
            }

            $staff->update($this->staffPayload($data, true));

            return response()->json([
                'ok' => true,
                'message' => 'Staff updated successfully.',
            ]);
        });
    }

    public function destroy(VendorEmployee $staff)
    {
        $photo = $staff->photo_path ?: $staff->image;

        if ($photo && file_exists(public_path($photo))) {
            @unlink(public_path($photo));
        }

        $staff->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Staff deleted successfully.',
        ]);
    }

    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        $table = (new VendorEmployee())->getTable();

        return $request->validate([
            'f_name' => ['required', 'string', 'max:100'],
            'l_name' => ['nullable', 'string', 'max:100'],

            'designation_id' => ['required', Designation::existsRuleForCurrentOrGlobalStore()],
            'monthly_salary' => ['required', 'numeric', 'min:0'],

            'phone' => ['nullable', 'string', 'max:40'],
            'email' => [
                'nullable',
                'email',
                'max:100',
                Rule::unique($table, 'email')->ignore($ignoreId),
            ],

            'address' => ['nullable', 'string'],
            'joining_date' => ['nullable', 'date'],

            'status' => ['required', Rule::in(['active', 'inactive', 'on_leave'])],

            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
    }

    private function staffPayload(array $data, bool $isUpdate = false): array
    {
        $staffStatus = $data['status'] ?? 'active';
        $photoPath = $data['photo_path'] ?? null;

        $payload = [
            'vendor_id' => \App\StorePanel\Helpers\storeConfigHelper::vendorId(),
            'store_id' => \App\StorePanel\Helpers\storeConfigHelper::storeId(),
            'employee_code' => $data['employee_code'] ?? null,

            'f_name' => $data['f_name'] ?? null,
            'l_name' => $data['l_name'] ?? null,

            'designation_id' => $data['designation_id'] ?? null,
            'monthly_salary' => $data['monthly_salary'] ?? 0,

            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'joining_date' => $data['joining_date'] ?? null,

            'staff_status' => $staffStatus,
            'status' => $staffStatus === 'active' ? 1 : 0,
        ];

        if ($photoPath) {
            $payload['photo_path'] = $photoPath;
            $payload['image'] = $photoPath;
        }

        if (! $isUpdate) {
            $payload['password'] = Hash::make(Str::random(48));
        }

        if ($isUpdate) {
            unset($payload['employee_code']);
        }

        return $this->onlyExistingColumns((new VendorEmployee())->getTable(), $payload);
    }

    private function onlyExistingColumns(string $table, array $data): array
    {
        if (! Schema::hasTable($table)) {
            return $data;
        }

        return collect($data)
            ->filter(fn ($value, $column) => Schema::hasColumn($table, $column))
            ->all();
    }

    private function savePhotoToPublic($file): string
    {
        $dir = public_path('staff');

        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $name = 'staff_' . date('Ymd_His') . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $name);

        return 'staff/' . $name;
    }

    private function nextEmployeeCode(): string
    {
        // employee_code is globally unique in the supplied schema, so the
        // sequence must be calculated across every store, not only the
        // current StoreScopedModel context. The enclosing transaction keeps
        // concurrent employee creation serialized against the locked rows.
        $codes = VendorEmployee::withoutGlobalScopes()
            ->whereNotNull('employee_code')
            ->lockForUpdate()
            ->pluck('employee_code');

        $max = $codes->reduce(function (int $carry, string $code): int {
            return preg_match('/^EMP-(\d+)$/', $code, $matches)
                ? max($carry, (int) $matches[1])
                : $carry;
        }, 0);

        return 'EMP-' . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }
}
