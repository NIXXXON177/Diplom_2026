<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ScreenResource;
use App\Models\Screen;
use Illuminate\Http\Request;

class ScreenController extends Controller
{
    public function index(Request $request)
    {
        $query = Screen::where('is_active', true);

        if ($request->has('location')) {
            $query->where('location', 'like', '%' . $request->location . '%');
        }

        $screens = $query->latest()->paginate(15);

        return ScreenResource::collection($screens);
    }

    public function show(Screen $screen)
    {
        if (!$screen->is_active) {
            return response()->json(['message' => 'Screen not found'], 404);
        }

        return new ScreenResource($screen);
    }
}
