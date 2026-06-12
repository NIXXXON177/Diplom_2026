<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\MediaFile;
use App\Models\MediaStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $query = MediaFile::with('tenant', 'status');

        if ($request->user()->isTenant()) {
            $query->where('tenant_id', $request->user()->tenant->id);
        }

        if ($request->has('status_id')) {
            $query->where('status_id', $request->status_id);
        }

        $media = $query->latest()->paginate(15);

        return MediaResource::collection($media);
    }

    public function store(Request $request)
    {
        if (!$request->user()->isTenant()) {
            return response()->json(['message' => 'Only tenants can upload media'], 403);
        }

        $request->validate([
            'file' => 'required|file|mimes:mp4,avi,mov,wmv,flv,webm|max:102400',
        ]);

        $file = $request->file('file');
        $storedName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName());
        $path = $file->storeAs('media', $storedName, 'public');
        $sizeMb = max(1, (int) ceil($file->getSize() / 1048576));
        $pendingStatus = MediaStatus::where('name', 'На модерации')->firstOrFail();

        $media = MediaFile::create([
            'tenant_id' => $request->user()->tenant->id,
            'file_name' => $storedName,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'duration_sec' => 0,
            'width_px' => 1920,
            'height_px' => 1080,
            'file_size_mb' => $sizeMb,
            'codec' => 'H264',
            'fps' => 25,
            'status_id' => $pendingStatus->id,
        ]);

        return new MediaResource($media->load('tenant', 'status'));
    }

    public function show(MediaFile $media)
    {
        if ($media->tenant_id !== request()->user()->tenant?->id && !request()->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return new MediaResource($media->load('tenant', 'status'));
    }

    public function destroy(MediaFile $media)
    {
        if ($media->tenant_id !== request()->user()->tenant?->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($media->status_id !== 1) {
            return response()->json(['message' => 'Cannot delete approved or rejected media'], 400);
        }

        Storage::disk('public')->delete($media->file_path);
        $media->delete();

        return response()->json(['message' => 'Media deleted successfully'], 200);
    }
}
