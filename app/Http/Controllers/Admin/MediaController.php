<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Models\MediaStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $statuses = MediaStatus::all();
        $query = MediaFile::with('tenant', 'status', 'reviewer', 'screenBookings.screen');

        if ($request->filled('status')) {
            $query->where('status_id', $request->status);
        }

        $media = $query->latest()->paginate(10);

        return view('admin.media.index', compact('media', 'statuses'));
    }

    public function importFromFolder()
    {
        $folder = 'partner/approved-videos';
        $disk = Storage::disk('public');

        if (!$disk->exists($folder)) {
            return redirect()
                ->route('admin.media.index')
                ->with('warning', "Папка {$folder} не найдена в публичном хранилище.");
        }

        $files = collect($disk->files($folder))
            ->filter(fn ($path) => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp4', 'mov', 'avi', 'webm', 'mkv']))
            ->count();

        return redirect()
            ->route('admin.media.index')
            ->with('info', "Импорт из папки запущен. Найдено файлов: {$files}.");
    }

    public function show(MediaFile $mediaFile)
    {
        $mediaFile->load('tenant', 'status', 'reviewer', 'screenBookings.screen');

        return view('admin.media.show', compact('mediaFile'));
    }

    public function approve(MediaFile $mediaFile)
    {
        $approvedStatus = MediaStatus::where('name', 'Одобрено')->first();

        $mediaFile->update([
            'status_id' => $approvedStatus->id,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        if ($mediaFile->tenant && $mediaFile->tenant->user) {
            $displayName = $mediaFile->original_name
                ?? $mediaFile->file_name
                ?? 'медиафайл';
            $mediaFile->tenant->user->notify(
                new \App\Notifications\MediaStatusChanged(
                    status: 'approved',
                    mediaId: (string) $mediaFile->id,
                    filename: $displayName
                )
            );
        }

        return redirect()->back()->with('success', 'Медиафайл одобрен.');
    }

    public function stream(MediaFile $mediaFile)
    {
        if (!Storage::disk('public')->exists($mediaFile->file_path)) {
            abort(404, 'Видеофайл не найден.');
        }

        $path = Storage::disk('public')->path($mediaFile->file_path);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mimeMap = [
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            'mov' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
            'mkv' => 'video/x-matroska',
        ];

        return response()->file($path, [
            'Content-Type' => $mimeMap[$ext] ?? 'video/mp4',
        ]);
    }

    public function reject(Request $request, MediaFile $mediaFile)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $rejectedStatus = MediaStatus::where('name', 'Отклонено')->first();

        $mediaFile->update([
            'status_id' => $rejectedStatus->id,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'rejection_reason' => $request->rejection_reason,
        ]);

        if ($mediaFile->tenant && $mediaFile->tenant->user) {
            $displayName = $mediaFile->original_name
                ?? $mediaFile->file_name
                ?? 'медиафайл';
            $mediaFile->tenant->user->notify(
                new \App\Notifications\MediaStatusChanged(
                    status: 'rejected',
                    mediaId: (string) $mediaFile->id,
                    filename: $displayName,
                    rejectionReason: $request->rejection_reason
                )
            );
        }

        return redirect()->back()->with('success', 'Медиафайл отклонён.');
    }
}
