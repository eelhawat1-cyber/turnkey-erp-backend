<?php

namespace App\Http\Controllers\Api\V1\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Rfq;
use App\Models\RfqAttachment;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RfqAttachmentController extends Controller
{
    use ApiResponse;

    public function store(Request $request, int $rfqId): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:51200', // 50MB
        ]);

        $companyId = auth()->user()->company_id;

        $rfq = Rfq::where('company_id', $companyId)->findOrFail($rfqId);

        $file = $request->file('file');
        $path = $file->store("rfq_attachments/{$rfqId}", 'public');

        $attachment = RfqAttachment::create([
            'rfq_id'     => $rfq->id,
            'file_name'  => $file->getClientOriginalName(),
            'file_path'  => $path,
            'file_url'   => Storage::url($path),
            'file_mime'  => $file->getMimeType(),
            'file_size'  => $file->getSize(),
            'created_by' => auth()->id(),
        ]);

        return $this->created($attachment);
    }

    public function destroy(int $rfqId, int $attachmentId): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $rfq = Rfq::where('company_id', $companyId)->findOrFail($rfqId);

        $attachment = RfqAttachment::where('rfq_id', $rfq->id)->findOrFail($attachmentId);

        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return $this->success(null, 'تم حذف المرفق بنجاح');
    }
}
