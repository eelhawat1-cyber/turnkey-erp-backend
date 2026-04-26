<?php
namespace App\Http\Controllers\Api\V1\Procurement;

use App\Http\Controllers\Controller;
use App\Models\PoAttachment;
use App\Models\PurchaseOrder;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PoAttachmentController extends Controller
{
    use ApiResponse;

    public function index(int $poId): JsonResponse
    {
        $po    = PurchaseOrder::where('company_id', auth()->user()->company_id)->findOrFail($poId);
        $files = $po->attachments()->with('uploader:id,name')->latest()->get();
        $files->each(fn($f) => $f->append('file_url'));

        return $this->success($files);
    }

    public function store(Request $request, int $poId): JsonResponse
    {
        $po = PurchaseOrder::where('company_id', auth()->user()->company_id)->findOrFail($poId);

        $request->validate([
            'file'        => 'required|file|mimes:pdf,jpg,jpeg,png,gif,doc,docx,xlsx,xls|max:20480',
            'description' => 'nullable|string|max:255',
        ]);

        $file = $request->file('file');
        $path = $file->store("po/{$poId}/attachments", 'public');

        $attachment = PoAttachment::create([
            'purchase_order_id' => $po->id,
            'file_name'         => $file->getClientOriginalName(),
            'file_path'         => $path,
            'file_mime'         => $file->getMimeType(),
            'file_size'         => $file->getSize(),
            'description'       => $request->description,
            'uploaded_by'       => auth()->id(),
        ]);

        $attachment->append('file_url');
        return $this->created($attachment, 'تم رفع المرفق بنجاح');
    }

    public function destroy(int $poId, int $attachmentId): JsonResponse
    {
        $po         = PurchaseOrder::where('company_id', auth()->user()->company_id)->findOrFail($poId);
        $attachment = PoAttachment::where('purchase_order_id', $po->id)->findOrFail($attachmentId);

        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return $this->success(null, 'تم حذف المرفق بنجاح');
    }
}
