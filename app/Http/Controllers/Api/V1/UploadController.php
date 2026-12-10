<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class UploadController extends Controller
{
    public function storeImage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $disk = config('services.marketplace_upload_disk');
        $path = Storage::disk($disk)->putFile(
            'products/'.$request->user()->id,
            $validated['image'],
            'public',
        );

        if ($path === false) {
            throw new RuntimeException('Unable to store the uploaded marketplace image.');
        }

        return response()->json([
            'path' => $path,
            'url' => Storage::disk($disk)->url($path),
        ], 201);
    }

    public function storeAvatar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $disk = config('services.marketplace_upload_disk');
        $path = Storage::disk($disk)->putFile(
            'avatars/'.$request->user()->id,
            $validated['image'],
            'public',
        );

        if ($path === false) {
            throw new RuntimeException('Unable to store the profile photo.');
        }

        return response()->json([
            'path' => $path,
            'url' => Storage::disk($disk)->url($path),
        ], 201);
    }
}
