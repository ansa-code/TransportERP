<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Models\Vehicle;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /*
    |--------------------------------------------------------------------------
    | Vendor Listing
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $search = $request->search;

        $vendorQuery = Vendor::query()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('vendor_name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('contact', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('service_type', 'like', "%{$search}%")
                        ->orWhere(
                            'supplied_vehicle_plates',
                            'like',
                            "%{$search}%"
                        );
                });
            });

        $totalVendors = (clone $vendorQuery)->count();

        $activeVendors = (clone $vendorQuery)
            ->where('status', 'Active')
            ->count();

        $inactiveVendors = (clone $vendorQuery)
            ->where('status', 'Inactive')
            ->count();

        $archivedVendors = (clone $vendorQuery)
            ->where('status', 'Archived')
            ->count();

        $vendors = (clone $vendorQuery)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view(
            'vendors.index',
            compact(
                'vendors',
                'search',
                'totalVendors',
                'activeVendors',
                'inactiveVendors',
                'archivedVendors'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Create Vendor Form
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $vehicles = Vehicle::orderBy('plate_number')->get();

        return view(
            'vendors.create',
            compact('vehicles')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Store Vendor
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->vendorValidationRules()
        );

        $validated['vendor_name'] = trim($validated['vendor_name']);
        $validated['company_name'] = trim($validated['company_name']);

        if ($this->vendorAlreadyExists(
            $validated['vendor_name'],
            $validated['company_name']
        )) {
            return back()
                ->withErrors([
                    'vendor_name' => 'A vendor with this Vendor Name and Company Name already exists.',
                ])
                ->withInput();
        }

        $validated = $this->prepareVendorData($validated);

        $vendor = Vendor::create($validated);

        $this->activityLogService->created(
            module: 'Vendors',
            subject: $vendor,
            description: "Created vendor record: {$vendor->vendor_name}."
        );

        return redirect()
            ->route('vendors.index')
            ->with(
                'success',
                'Vendor Added Successfully!'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Quick Store Vendor (Maintenance Modal)
    |--------------------------------------------------------------------------
    */

    public function quickStore(Request $request)
    {
        $validated = $request->validate(
            $this->vendorValidationRules()
        );

        $validated['vendor_name'] = trim($validated['vendor_name']);
        $validated['company_name'] = trim($validated['company_name']);

        if ($this->vendorAlreadyExists(
            $validated['vendor_name'],
            $validated['company_name']
        )) {
            return response()->json([
                'message' => 'A vendor with this Vendor Name and Company Name already exists.',
                'errors' => [
                    'vendor_name' => [
                        'A vendor with this Vendor Name and Company Name already exists.',
                    ],
                ],
            ], 422);
        }

        $validated = $this->prepareVendorData($validated);

        $vendor = Vendor::create($validated);

        $this->activityLogService->created(
            module: 'Vendors',
            subject: $vendor,
            description: "Created vendor record: {$vendor->vendor_name}."
        );

        return response()->json([
            'message' => 'Vendor Added Successfully!',
            'vendor' => [
                'id' => $vendor->id,
                'vendor_name' => $vendor->vendor_name,
                'company_name' => $vendor->company_name,
            ],
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Show Vendor
    |--------------------------------------------------------------------------
    */

    public function show(string $id)
    {
        $vendor = Vendor::findOrFail($id);

        return view(
            'vendors.show',
            compact('vendor')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Vendor Form
    |--------------------------------------------------------------------------
    */

    public function edit(string $id)
    {
        $vendor = Vendor::findOrFail($id);

        $vehicles = Vehicle::orderBy('plate_number')->get();

        return view(
            'vendors.edit',
            compact(
                'vendor',
                'vehicles'
            )
        );
    }
    /*
    |--------------------------------------------------------------------------
    | Update Vendor
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, string $id)
    {
        $vendor = Vendor::findOrFail($id);

        $validated = $request->validate($this->vendorValidationRules());

        $validated['vendor_name'] = trim($validated['vendor_name']);
        $validated['company_name'] = trim($validated['company_name']);

        if ($this->vendorAlreadyExists(
            $validated['vendor_name'],
            $validated['company_name'],
            $vendor->id
        )) {
            return back()
                ->withErrors([
                    'vendor_name' => 'Another vendor with this Vendor Name and Company Name already exists.',
                ])
                ->withInput();
        }

        $validated = $this->prepareVendorData($validated);

        $oldValues = $vendor->getAttributes();

        $vendor->update($validated);

        $this->activityLogService->updated(
            module: 'Vendors',
            subject: $vendor,
            oldValues: $oldValues,
            newValues: $vendor->getAttributes(),
            description: "Updated vendor record: {$vendor->vendor_name}."
        );

        return redirect()
            ->route('vendors.index')
            ->with(
                'success',
                'Vendor Updated Successfully!'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Vendor
    |--------------------------------------------------------------------------
    */

    public function destroy(string $id)
    {
        $vendor = Vendor::findOrFail($id);

        $oldValues = $vendor->getAttributes();
        $vendorName = $vendor->vendor_name;

        $this->activityLogService->deleted(
            module: 'Vendors',
            subject: $vendor,
            oldValues: $oldValues,
            description: "Deleted vendor record: {$vendorName}."
        );

        $vendor->delete();

        return redirect()
            ->route('vendors.index')
            ->with(
                'success',
                'Vendor Deleted Successfully!'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Vendor Validation Rules
    |--------------------------------------------------------------------------
    */

    private function vendorValidationRules(): array
    {
        return [
            'vendor_name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[\pL\s&.,\'-]+$/u',
            ],

            'company_name' => [
                'required',
                'string',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:50',
            ],

            'contact' => [
                'nullable',
                'string',
                'max:255',
            ],

            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                'regex:/^[A-Za-z0-9._%+-]+@gmail\.com$/i',
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'service_type' => [
                'required',
                'array',
                'min:1',
            ],

            'service_type.*' => [
                'required',
                'string',
                'max:100',
            ],

            'supplied_vehicle_plates' => [
                'nullable',
                'array',
            ],

            'supplied_vehicle_plates.*' => [
                'required',
                'string',
                'exists:vehicles,plate_number',
            ],

            'rate_per_day' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999.99',
                'regex:/^\d{1,9}(\.\d{1,2})?$/',
            ],

            'rate_per_month' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999.99',
                'regex:/^\d{1,9}(\.\d{1,2})?$/',
            ],

            'rate_per_trip' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999.99',
                'regex:/^\d{1,9}(\.\d{1,2})?$/',
            ],

            'custom_rate' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999.99',
                'regex:/^\d{1,9}(\.\d{1,2})?$/',
            ],

            'custom_rate_label' => [
                'nullable',
                'string',
                'max:255',
            ],

            'payment_terms' => [
                'nullable',
                'string',
                'max:255',
            ],

            'payment_terms_days' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'tax_registration_data' => [
                'nullable',
                'string',
            ],

            'status' => [
                'required',
                'in:Active,Inactive,Archived',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Check Duplicate Vendor
    |--------------------------------------------------------------------------
    */

    private function vendorAlreadyExists(
        string $vendorName,
        string $companyName,
        ?int $ignoreId = null
    ): bool {
        return Vendor::query()
            ->whereRaw(
                'LOWER(TRIM(vendor_name)) = ?',
                [mb_strtolower(trim($vendorName))]
            )
            ->whereRaw(
                'LOWER(TRIM(company_name)) = ?',
                [mb_strtolower(trim($companyName))]
            )
            ->when($ignoreId, function ($query) use ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            })
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Prepare Vendor Data
    |--------------------------------------------------------------------------
    */

    private function prepareVendorData(array $validated): array
    {
        $validated['address'] = $validated['address'] ?? '';

        $validated['service_type'] = implode(
            ', ',
            $validated['service_type']
        );

        $validated['supplied_vehicle_plates'] =
            !empty($validated['supplied_vehicle_plates'])
                ? implode(
                    ', ',
                    $validated['supplied_vehicle_plates']
                )
                : null;

        return $validated;
    }
}