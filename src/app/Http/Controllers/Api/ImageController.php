<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadImageRequest;
use App\Jobs\ProcessImageUpload;
use App\Models\Image;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImageController extends Controller
{
    public function __construct(private ImageService $imageService) {}

    public function upload(UploadImageRequest $request): JsonResponse
    {
        $image = $this->imageService->upload(
            $request->file('image'),
            $request->user()
        );

        return response()->json([
            'message' => 'Image uploaded successfully.',
            'image' => $this->formatImage($image),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $images = $request->user()
            ->images()
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json([
            'data' => $images->getCollection()->map(fn ($img) => $this->formatImage($img)),
            'meta' => [
                'current_page' => $images->currentPage(),
                'last_page' => $images->lastPage(),
                'per_page' => $images->perPage(),
                'total' => $images->total(),
            ],
        ]);
    }

    public function show(Request $request, int $id): BinaryFileResponse|JsonResponse
    {
        $image = $request->user()->images()->findOrFail($id);

        $path = $this->imageService->getStoragePath($image);

        if (! file_exists($path)) {
            return response()->json(['message' => 'File not found.'], 404);
        }

        return response()->file($path, [
            'Content-Type' => $image->mime_type,
            'Content-Disposition' => 'inline; filename="' . $image->original_filename . '"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $image = $request->user()->images()->findOrFail($id);

        $this->imageService->delete($image);

        return response()->json(['message' => 'Image deleted successfully.']);
    }

    private function formatImage(Image $image): array
    {
        return [
            'id' => $image->id,
            'original_filename' => $image->original_filename,
            'file_size' => $image->file_size,
            'mime_type' => $image->mime_type,
            'url' => url("/api/images/{$image->id}"),
            'created_at' => $image->created_at->toISOString(),
        ];
    }
}
