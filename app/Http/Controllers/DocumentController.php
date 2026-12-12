<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Document;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $documentType = $request->input('document_type');
        $duePeriod = $request->input('due_period');

        $documentsQuery = Document::query()
            ->where('is_current', true)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('document_type', 'like', "%{$search}%")
                        ->orWhere('document_number', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHasMorph(
                            'related',
                            [
                                Vehicle::class,
                                Driver::class,
                                Client::class,
                                Vendor::class,
                            ],
                            function ($relatedQuery, $type) use ($search) {
                                if ($type === Vehicle::class) {
                                    $relatedQuery->where(
                                        'plate_number',
                                        'like',
                                        "%{$search}%"
                                    );
                                } elseif ($type === Driver::class) {
                                    $relatedQuery->where(
                                        'driver_name',
                                        'like',
                                        "%{$search}%"
                                    );
                                } elseif ($type === Client::class) {
                                    $relatedQuery->where(
                                        'client_name',
                                        'like',
                                        "%{$search}%"
                                    );
                                } elseif ($type === Vendor::class) {
                                    $relatedQuery->where(
                                        'vendor_name',
                                        'like',
                                        "%{$search}%"
                                    );
                                }
                            }
                        );
                });
            })
            ->when($documentType, function ($query) use ($documentType) {
                if ($documentType === 'License') {
                    $query->whereIn('document_type', [
                        'License',
                        'Driver License',
                        'Driving License',
                    ]);
                } elseif ($documentType === 'Registration') {
                    $query->whereIn('document_type', [
                        'Registration',
                        'Vehicle Registration',
                        'Truck Registration',
                    ]);
                } elseif ($documentType === 'Insurance') {
                    $query->whereIn('document_type', [
                        'Insurance',
                        'Vehicle Insurance',
                    ]);
                } else {
                    $query->where('document_type', $documentType);
                }
            })
            ->when($duePeriod, function ($query) use ($duePeriod) {
                $today = now()->startOfDay();

                if ($duePeriod === 'overdue') {
                    $query->whereNotNull('expiry_date')
                        ->whereDate('expiry_date', '<', $today);
                } elseif (in_array($duePeriod, ['7', '15', '30'], true)) {
                    $query->whereNotNull('expiry_date')
                        ->whereDate('expiry_date', '>=', $today)
                        ->whereDate(
                            'expiry_date',
                            '<=',
                            $today->copy()->addDays((int) $duePeriod)
                        );
                }
            });

        $documents = $documentsQuery
            ->orderByRaw('expiry_date IS NULL')
            ->orderBy('expiry_date')
            ->orderByDesc('created_at')
            ->get();

        $today = now()->startOfDay();

        $stats = [
            'visa_expiry' => Document::where('document_type', 'Visa')
                ->where('is_current', true)
                ->whereNotNull('expiry_date')
                ->count(),

            'license_expiry' => Document::whereIn('document_type', [
                'License',
                'Driver License',
                'Driving License',
            ])
                ->where('is_current', true)
                ->whereNotNull('expiry_date')
                ->count(),

            'registration_expiry' => Document::whereIn('document_type', [
                'Registration',
                'Vehicle Registration',
                'Truck Registration',
            ])
                ->where('is_current', true)
                ->whereNotNull('expiry_date')
                ->count(),

            'insurance_expiry' => Document::whereIn('document_type', [
                'Insurance',
                'Vehicle Insurance',
            ])
                ->where('is_current', true)
                ->whereNotNull('expiry_date')
                ->count(),

            'expired' => Document::where('is_current', true)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<', $today)
                ->count(),

            'expiring_30_days' => Document::where('is_current', true)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '>=', $today)
                ->whereDate(
                    'expiry_date',
                    '<=',
                    $today->copy()->addDays(30)
                )
                ->count(),
        ];

        return view('documents.index', compact(
            'documents',
            'stats',
            'search',
            'documentType',
            'duePeriod'
        ));
    }

    public function create(): View
    {
        $vehicles = Vehicle::orderBy('plate_number')->get();
        $drivers = Driver::orderBy('driver_name')->get();
        $clients = Client::orderBy('client_name')->get();
        $vendors = Vendor::orderBy('vendor_name')->get();

        return view('documents.create', compact(
            'vehicles',
            'drivers',
            'clients',
            'vendors'
        ));
    }

    /**
     * Upload a document directly without approval.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'string', 'max:100'],
            'document_number' => [
                'nullable',
                'string',
                'max:150',
                'regex:/^[A-Za-z0-9\/._# -]+$/',
            ],
            'related_type' => [
                'required',
                'in:vehicle,driver,client,vendor',
            ],
            'related_id' => ['required', 'integer'],
            'issue_date' => [
                'nullable',
                'required_with:expiry_date',
                'date',
            ],
            'expiry_date' => [
                'nullable',
                'date',
                'after:issue_date',
            ],
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp,doc,docx',
                'max:10240',
            ],
            'notes' => ['nullable', 'string'],
        ], [
            'document_number.regex' =>
                'Document Number may contain only letters, numbers, spaces, slashes, dots, underscores, hyphens and #.',
            'document_number.max' =>
                'Document Number cannot exceed 150 characters.',
            'issue_date.required_with' =>
                'Issue Date is required when an Expiry Date is entered.',
            'expiry_date.after' =>
                'Expiry Date must be later than Issue Date.',
        ]);

        $modelClass = $this->resolveRelatedModel(
            $validated['related_type']
        );

        $this->validateTrackedDocument(
            $validated['document_type'],
            $modelClass,
            $validated['expiry_date'] ?? null
        );

        abort_unless(
            $modelClass::whereKey($validated['related_id'])->exists(),
            422,
            'Selected related record does not exist.'
        );

        $file = $request->file('file');
        $filePath = $file->store('documents', 'public');

        try {
            DB::transaction(function () use (
                $validated,
                $file,
                $filePath,
                $modelClass
            ) {
                $document = Document::create([
                    'document_type' => $validated['document_type'],
                    'document_number' => $validated['document_number'] ?? null,
                    'issue_date' => $validated['issue_date'] ?? null,
                    'expiry_date' => $validated['expiry_date'] ?? null,
                    'related_type' => $modelClass,
                    'related_id' => $validated['related_id'],
                    'file_path' => $filePath,
                    'original_file_name' => $file->getClientOriginalName(),
                    'file_mime_type' => $file->getClientMimeType(),
                    'status' => 'active',
                    'version' => 1,
                    'is_current' => true,
                    'notes' => $validated['notes'] ?? null,
                ]);

                $this->syncRelatedExpiry($document);
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($filePath);
            throw $exception;
        }

        return redirect()
            ->route('documents.index')
            ->with('success', 'Document uploaded successfully.');
    }

    public function show(Document $document): View
    {
        $document->load([
            'parentDocument',
            'versions',
            'related',
        ]);

        return view('documents.show', compact('document'));
    }

    public function file(Document $document)
    {
        abort_unless($document->file_path, 404);

        $disk = Storage::disk('public');

        abort_unless(
            $disk->exists($document->file_path),
            404
        );

        return $disk->response(
            $document->file_path,
            $document->original_file_name
        );
    }

    public function edit(Document $document): View
    {
        $vehicles = Vehicle::orderBy('plate_number')->get();
        $drivers = Driver::orderBy('driver_name')->get();
        $clients = Client::orderBy('client_name')->get();
        $vendors = Vendor::orderBy('vendor_name')->get();

        return view('documents.edit', compact(
            'document',
            'vehicles',
            'drivers',
            'clients',
            'vendors'
        ));
    }

    /**
     * Update document details directly without approval.
     */
    public function update(
        Request $request,
        Document $document
    ): RedirectResponse {
        $validated = $request->validate([
            'document_type' => ['required', 'string', 'max:100'],
            'document_number' => [
                'nullable',
                'string',
                'max:150',
                'regex:/^[A-Za-z0-9\/._# -]+$/',
            ],
            'related_type' => [
                'required',
                'in:vehicle,driver,client,vendor',
            ],
            'related_id' => ['required', 'integer'],
            'issue_date' => [
                'nullable',
                'required_with:expiry_date',
                'date',
            ],
            'expiry_date' => [
                'nullable',
                'date',
                'after:issue_date',
            ],
            'notes' => ['nullable', 'string'],
        ], [
            'document_number.regex' =>
                'Document Number may contain only letters, numbers, spaces, slashes, dots, underscores, hyphens and #.',
            'document_number.max' =>
                'Document Number cannot exceed 150 characters.',
            'issue_date.required_with' =>
                'Issue Date is required when an Expiry Date is entered.',
            'expiry_date.after' =>
                'Expiry Date must be later than Issue Date.',
        ]);

        abort_unless(
            $document->is_current,
            422,
            'Only the current document can be edited.'
        );

        $modelClass = $this->resolveRelatedModel(
            $validated['related_type']
        );

        $this->validateTrackedDocument(
            $validated['document_type'],
            $modelClass,
            $validated['expiry_date'] ?? null
        );

        abort_unless(
            $modelClass::whereKey($validated['related_id'])->exists(),
            422,
            'Selected related record does not exist.'
        );

        DB::transaction(function () use (
            $validated,
            $document,
            $modelClass
        ) {
            $document->update([
                'document_type' => $validated['document_type'],
                'document_number' => $validated['document_number'] ?? null,
                'issue_date' => $validated['issue_date'] ?? null,
                'expiry_date' => $validated['expiry_date'] ?? null,
                'related_type' => $modelClass,
                'related_id' => (int) $validated['related_id'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->syncRelatedExpiry($document->fresh());
        });

        return redirect()
            ->route('documents.show', $document)
            ->with('success', 'Document updated successfully.');
    }
    /**
     * Replace a document directly and activate the new version.
     */
    public function replace(
        Request $request,
        Document $document
    ): RedirectResponse {
        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp,doc,docx',
                'max:10240',
            ],
            'document_number' => [
                'nullable',
                'string',
                'max:150',
                'regex:/^[A-Za-z0-9\/._# -]+$/',
            ],
            'issue_date' => [
                'nullable',
                'required_with:expiry_date',
                'date',
            ],
            'expiry_date' => [
                'nullable',
                'date',
                'after:issue_date',
            ],
            'notes' => ['nullable', 'string'],
        ], [
            'document_number.regex' =>
                'Document Number may contain only letters, numbers, spaces, slashes, dots, underscores, hyphens and #.',
            'document_number.max' =>
                'Document Number cannot exceed 150 characters.',
            'issue_date.required_with' =>
                'Issue Date is required when an Expiry Date is entered.',
            'expiry_date.after' =>
                'Expiry Date must be later than Issue Date.',
        ]);

        abort_unless(
            $document->is_current,
            422,
            'Only the current document can be replaced.'
        );

        $finalExpiryDate = $validated['expiry_date']
            ?? $document->expiry_date;

        $finalIssueDate = $validated['issue_date']
            ?? $document->issue_date;

        if (
            $finalExpiryDate
            && $finalIssueDate
            && \Carbon\Carbon::parse($finalExpiryDate)->lessThanOrEqualTo(
                \Carbon\Carbon::parse($finalIssueDate)
            )
        ) {
            throw ValidationException::withMessages([
                'expiry_date' => [
                    'Expiry Date must be later than Issue Date.',
                ],
            ]);
        }

        $this->validateTrackedDocument(
            $document->document_type,
            $document->related_type,
            $finalExpiryDate
        );

        $rootDocumentId = $document->parent_document_id
            ?: $document->id;

        $file = $request->file('file');
        $filePath = $file->store('documents', 'public');

        try {
            DB::transaction(function () use (
                $document,
                $validated,
                $file,
                $filePath,
                $rootDocumentId,
                $finalExpiryDate,
                $finalIssueDate
            ) {
                $root = Document::whereKey($rootDocumentId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $latestVersion = Document::where(function ($query) use (
                    $rootDocumentId
                ) {
                    $query->where('id', $rootDocumentId)
                        ->orWhere('parent_document_id', $rootDocumentId);
                })->max('version');

                $newVersion = ((int) $latestVersion) + 1;

                // Previous current version becomes archived.
                Document::where(function ($query) use ($rootDocumentId) {
                    $query->where('id', $rootDocumentId)
                        ->orWhere('parent_document_id', $rootDocumentId);
                })
                    ->where('is_current', true)
                    ->update([
                        'is_current' => false,
                        'status' => 'archived',
                    ]);

                $newDocument = Document::create([
                    'document_type' => $document->document_type,

                    'document_number' => $validated['document_number']
                        ?? $document->document_number,

                    'issue_date' => $finalIssueDate,
                    'expiry_date' => $finalExpiryDate,

                    'related_type' => $document->related_type,
                    'related_id' => $document->related_id,

                    'file_path' => $filePath,
                    'original_file_name' => $file->getClientOriginalName(),
                    'file_mime_type' => $file->getClientMimeType(),

                    'status' => 'active',
                    'parent_document_id' => $rootDocumentId,
                    'version' => $newVersion,
                    'is_current' => true,

                    'notes' => $validated['notes']
                        ?? $document->notes,
                ]);

                $this->syncRelatedExpiry($newDocument);
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($filePath);
            throw $exception;
        }

        return redirect()
            ->route('documents.show', $document->fresh())
            ->with(
                'success',
                'Document replaced successfully. The new version is now active.'
            );
    }

    public function destroy(Document $document): RedirectResponse
    {
        DB::transaction(function () use ($document) {
            $documentsToDelete = collect([$document])
                ->merge($document->versions)
                ->unique('id');

            foreach ($documentsToDelete as $version) {
                if ($version->file_path) {
                    Storage::disk('public')->delete(
                        $version->file_path
                    );
                }
            }

            $document->versions()->delete();

            if ($document->parent_document_id) {
                $document->parentDocument()->delete();
            }

            $document->delete();
        });

        return redirect()
            ->route('documents.index')
            ->with('success', 'Document deleted successfully.');
    }

    /**
     * Validate document type, related entity and expiry requirements.
     */
    private function validateTrackedDocument(
        string $documentType,
        string $relatedModel,
        mixed $expiryDate
    ): void {
        $type = strtolower(trim($documentType));

        $expectedModel = match ($type) {
            'registration',
            'vehicle registration',
            'truck registration',
            'insurance',
            'vehicle insurance' => Vehicle::class,

            'license',
            'driver license',
            'driving license',
            'visa' => Driver::class,

            default => null,
        };

        if ($expectedModel === null) {
            return;
        }

        if ($relatedModel !== $expectedModel) {
            throw ValidationException::withMessages([
                'related_type' => [
                    in_array($type, [
                        'registration',
                        'vehicle registration',
                        'truck registration',
                        'insurance',
                        'vehicle insurance',
                    ], true)
                        ? 'Registration and Insurance documents must be linked to a Vehicle.'
                        : 'License and Visa documents must be linked to a Driver.',
                ],
            ]);
        }

        if (blank($expiryDate)) {
            throw ValidationException::withMessages([
                'expiry_date' => [
                    'Expiry Date is required for this document type. Please enter a valid expiry date.',
                ],
            ]);
        }
    }

    /**
     * Synchronize approved/current document expiry with Vehicle or Driver.
     */
    private function syncRelatedExpiry(Document $document): void
    {
        $type = strtolower(trim($document->document_type));
        $expiryDate = $document->expiry_date;

        $registrationTypes = [
            'registration',
            'vehicle registration',
            'truck registration',
        ];

        $insuranceTypes = [
            'insurance',
            'vehicle insurance',
        ];

        $licenseTypes = [
            'license',
            'driver license',
            'driving license',
        ];

        $visaTypes = ['visa'];

        if (in_array($type, $registrationTypes, true)) {
            $vehicle = $document->related;

            abort_unless(
                $vehicle instanceof Vehicle,
                422,
                'Registration document must be linked to a valid vehicle.'
            );

            abort_unless(
                $expiryDate,
                422,
                'Registration expiry date is missing.'
            );

            $vehicle->update([
                'registration_expiry' => $expiryDate->toDateString(),
            ]);
        } elseif (in_array($type, $insuranceTypes, true)) {
            $vehicle = $document->related;

            abort_unless(
                $vehicle instanceof Vehicle,
                422,
                'Insurance document must be linked to a valid vehicle.'
            );

            abort_unless(
                $expiryDate,
                422,
                'Insurance expiry date is missing.'
            );

            $vehicle->update([
                'insurance_expiry' => $expiryDate->toDateString(),
            ]);
        } elseif (in_array($type, $licenseTypes, true)) {
            $driver = $document->related;

            abort_unless(
                $driver instanceof Driver,
                422,
                'License document must be linked to a valid driver.'
            );

            abort_unless(
                $expiryDate,
                422,
                'License expiry date is missing.'
            );

            $driver->update([
                'license_expiry' => $expiryDate->toDateString(),
            ]);
        } elseif (in_array($type, $visaTypes, true)) {
            $driver = $document->related;

            abort_unless(
                $driver instanceof Driver,
                422,
                'Visa document must be linked to a valid driver.'
            );

            abort_unless(
                $expiryDate,
                422,
                'Visa expiry date is missing.'
            );

            $driver->update([
                'visa_expiry' => $expiryDate->toDateString(),
            ]);
        }
    }

    /**
     * Resolve the selected related model.
     */
    private function resolveRelatedModel(string $type): string
    {
        return match ($type) {
            'vehicle' => Vehicle::class,
            'driver' => Driver::class,
            'client' => Client::class,
            'vendor' => Vendor::class,
        };
    }
}