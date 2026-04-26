<?php
namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Models\VendorDocument;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VendorController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $vendors = Vendor::where('company_id', $companyId)
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%' . $search . '%')
                          ->orWhere('code', 'like', '%' . $search . '%');
                });
            })
            ->when($request->filled('status'),   fn($q) => $q->where('status',   $request->status))
            ->when($request->filled('category'), fn($q) => $q->where('category', $request->category))
            ->latest()
            ->paginate(15);

        return $this->paginated($vendors);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'                   => 'required|string|max:255',
            'code'                   => 'nullable|string|max:50',
            'category'               => 'nullable|in:material,service,consultant,contractor,equipment,it',
            'email'                  => 'nullable|email|max:255',
            'emails'                 => 'nullable|array',
            'emails.*.name'          => 'nullable|string|max:255',
            'emails.*.email'         => 'nullable|email|max:255',
            'phone'                  => 'nullable|string|max:50',
            'phones'                 => 'nullable|array',
            'phones.*.name'          => 'nullable|string|max:255',
            'phones.*.number'        => 'nullable|string|max:50',
            // Unified contacts book
            'contacts'               => 'nullable|array',
            'contacts.*.name'        => 'nullable|string|max:255',
            'contacts.*.job_title'   => 'nullable|string|max:255',
            'contacts.*.phone'       => 'nullable|string|max:50',
            'contacts.*.email'       => 'nullable|email|max:255',
            'contact_person'         => 'nullable|string|max:255',
            'address'                => 'nullable|string',
            'city'                   => 'nullable|string|max:100',
            'commercial_register'    => 'nullable|string|max:100',
            'vat_number'             => 'nullable|string|max:100',
            'status'                 => 'sometimes|in:active,inactive,blacklisted',
            'logo'                   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            // Bank info
            'bank_name'              => 'nullable|string|max:150',
            'account_name'           => 'nullable|string|max:255',
            'account_number'         => 'nullable|string|max:100',
            'iban'                   => 'nullable|string|max:50',
            'swift_code'             => 'nullable|string|max:20',
            'banks'                  => 'nullable|array',
            'banks.*.bank_name'      => 'nullable|string|max:150',
            'banks.*.account_name'   => 'nullable|string|max:255',
            'banks.*.account_number' => 'nullable|string|max:100',
            'banks.*.iban'           => 'nullable|string|max:50',
            'banks.*.swift_code'     => 'nullable|string|max:20',
            'banks.*.is_default'     => 'nullable|boolean',
        ]);

        $data = $request->except(['logo']);
        $data['company_id'] = auth()->user()->company_id;
        $data['status']     = $request->input('status', 'active');

        // Handle logo upload
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('vendors/logos', 'public');
            $data['logo_path'] = $path;
        }

        $vendor = Vendor::create($data);

        return $this->created($vendor, 'تم إنشاء المورد بنجاح');
    }

    public function show(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $vendor = Vendor::with([
                'documents.uploader:id,name',
            ])
            ->where('company_id', $companyId)
            ->findOrFail($id);

        // Recent purchase orders (last 10)
        $recentPos = \App\Models\PurchaseOrder::with(['warehouse:id,name'])
            ->where('company_id', $companyId)
            ->where('vendor_id', $vendor->id)
            ->latest()
            ->limit(10)
            ->get(['id','po_number','po_date','status','total_amount','currency','warehouse_id']);

        // Stats
        $allPos = \App\Models\PurchaseOrder::where('company_id', $companyId)
            ->where('vendor_id', $vendor->id)
            ->selectRaw('COUNT(*) as total_orders, COALESCE(SUM(total_amount),0) as total_spent')
            ->first();

        $stats = [
            'total_orders'    => (int) $allPos->total_orders,
            'total_spent'     => (float) $allPos->total_spent,
            'total_documents' => $vendor->documents->count(),
        ];

        return $this->success([
            'vendor'     => $vendor,
            'recent_pos' => $recentPos,
            'stats'      => $stats,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $vendor = Vendor::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $request->validate([
            'name'                   => 'sometimes|string|max:255',
            'code'                   => 'nullable|string|max:50',
            'category'               => 'nullable|in:material,service,consultant,contractor,equipment,it',
            'email'                  => 'nullable|email|max:255',
            'emails'                 => 'nullable|array',
            'emails.*.name'          => 'nullable|string|max:255',
            'emails.*.email'         => 'nullable|email|max:255',
            'phone'                  => 'nullable|string|max:50',
            'phones'                 => 'nullable|array',
            'phones.*.name'          => 'nullable|string|max:255',
            'phones.*.number'        => 'nullable|string|max:50',
            // Unified contacts book
            'contacts'               => 'nullable|array',
            'contacts.*.name'        => 'nullable|string|max:255',
            'contacts.*.job_title'   => 'nullable|string|max:255',
            'contacts.*.phone'       => 'nullable|string|max:50',
            'contacts.*.email'       => 'nullable|email|max:255',
            'contact_person'         => 'nullable|string|max:255',
            'address'                => 'nullable|string',
            'city'                   => 'nullable|string|max:100',
            'commercial_register'    => 'nullable|string|max:100',
            'vat_number'             => 'nullable|string|max:100',
            'status'                 => 'sometimes|in:active,inactive,blacklisted',
            'logo'                   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            // Bank info
            'bank_name'              => 'nullable|string|max:150',
            'account_name'           => 'nullable|string|max:255',
            'account_number'         => 'nullable|string|max:100',
            'iban'                   => 'nullable|string|max:50',
            'swift_code'             => 'nullable|string|max:20',
            'banks'                  => 'nullable|array',
            'banks.*.bank_name'      => 'nullable|string|max:150',
            'banks.*.account_name'   => 'nullable|string|max:255',
            'banks.*.account_number' => 'nullable|string|max:100',
            'banks.*.iban'           => 'nullable|string|max:50',
            'banks.*.swift_code'     => 'nullable|string|max:20',
            'banks.*.is_default'     => 'nullable|boolean',
        ]);

        $data = $request->except(['logo']);

        if ($request->hasFile('logo')) {
            // Delete old logo
            if ($vendor->logo_path) {
                Storage::disk('public')->delete($vendor->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('vendors/logos', 'public');
        }

        $vendor->update($data);

        return $this->success($vendor->fresh(), 'تم تحديث المورد بنجاح');
    }

    public function destroy(int $id): JsonResponse
    {
        $vendor = Vendor::where('company_id', auth()->user()->company_id)->findOrFail($id);
        if ($vendor->logo_path) {
            Storage::disk('public')->delete($vendor->logo_path);
        }
        $vendor->delete();
        return $this->success(null, 'تم حذف المورد بنجاح');
    }

    public function dropdown(): JsonResponse
    {
        $vendors = Vendor::where('company_id', auth()->user()->company_id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'category']);

        return $this->success($vendors);
    }

    // ── Documents ────────────────────────────────────────────────────────────

    public function uploadDocument(Request $request, int $id): JsonResponse
    {
        $vendor = Vendor::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $request->validate([
            'file'          => 'required|file|mimes:pdf,jpg,jpeg,png,gif,doc,docx,xlsx,xls|max:10240',
            'document_name' => 'required|string|max:255',
            'document_type' => 'nullable|string|max:100',
            'notes'         => 'nullable|string|max:500',
        ]);

        $file = $request->file('file');
        $path = $file->store("vendors/{$id}/documents", 'public');

        $doc = VendorDocument::create([
            'vendor_id'     => $vendor->id,
            'document_name' => $request->document_name,
            'document_type' => $request->document_type,
            'file_name'     => $file->getClientOriginalName(),
            'file_path'     => $path,
            'file_mime'     => $file->getMimeType(),
            'file_size'     => $file->getSize(),
            'uploaded_by'   => auth()->id(),
            'notes'         => $request->notes,
        ]);

        return $this->created($doc, 'تم رفع الوثيقة بنجاح');
    }

    public function deleteDocument(int $vendorId, int $docId): JsonResponse
    {
        $vendor = Vendor::where('company_id', auth()->user()->company_id)->findOrFail($vendorId);
        $doc    = VendorDocument::where('vendor_id', $vendor->id)->findOrFail($docId);

        Storage::disk('public')->delete($doc->file_path);
        $doc->delete();

        return $this->success(null, 'تم حذف الوثيقة بنجاح');
    }
}
