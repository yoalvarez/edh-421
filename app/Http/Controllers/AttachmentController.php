<?php

namespace App\Http\Controllers;

use App\Models\TicketAttachment;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public function show(TicketAttachment $attachment): Response
    {
        if ($attachment->file_path && Storage::disk('public')->exists($attachment->file_path)) {
            $fileData = Storage::disk('public')->get($attachment->file_path);
        } elseif ($attachment->file_data) {
            $fileData = base64_decode($attachment->file_data);
        } else {
            abort(404, 'File tidak ditemukan');
        }

        return response($fileData, 200, [
            'Content-Type' => $attachment->file_type,
            'Content-Disposition' => 'inline; filename="'.$attachment->file_name.'"',
            'Content-Length' => strlen($fileData),
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }

    public function download(TicketAttachment $attachment): Response
    {
        if ($attachment->file_path && Storage::disk('public')->exists($attachment->file_path)) {
            $fileData = Storage::disk('public')->get($attachment->file_path);
        } elseif ($attachment->file_data) {
            $fileData = base64_decode($attachment->file_data);
        } else {
            abort(404, 'File tidak ditemukan');
        }

        return response($fileData, 200, [
            'Content-Type' => $attachment->file_type,
            'Content-Disposition' => 'attachment; filename="'.$attachment->file_name.'"',
            'Content-Length' => strlen($fileData),
        ]);
    }
}
