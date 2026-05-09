<?php

namespace App\Services;

use App\Models\Image;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Laravel\Facades\Image as ImageProcessor;

class ImageService
{
    public function upload(UploadedFile $file, User $user): Image
    {
        $hash = hash_file('sha256', $file->getRealPath());

        $existing = Image::where('file_hash', $hash)->first();

        if ($existing) {
            return Image::create([
                'user_id' => $user->id,
                'original_filename' => $file->getClientOriginalName(),
                'stored_filename' => $existing->stored_filename,
                'file_hash' => $hash,
                'file_size' => $existing->file_size,
                'mime_type' => $existing->mime_type,
                'path' => $existing->path,
            ]);
        }

        $processedImage = $this->compress($file);
        $filename = $hash . '.webp';
        $path = 'images/' . $filename;

        Storage::disk('local')->put($path, $processedImage->toWebp(config('images.quality', 80)));

        $storedSize = Storage::disk('local')->size($path);

        return Image::create([
            'user_id' => $user->id,
            'original_filename' => $file->getClientOriginalName(),
            'stored_filename' => $filename,
            'file_hash' => $hash,
            'file_size' => $storedSize,
            'mime_type' => 'image/webp',
            'path' => $path,
        ]);
    }

    private function compress(UploadedFile $file): ImageInterface
    {
        return ImageProcessor::read($file->getRealPath())
            ->scaleDown(width: 3840);
    }

    public function getStoragePath(Image $image): string
    {
        return Storage::disk('local')->path($image->path);
    }

    public function delete(Image $image): void
    {
        $otherReferences = Image::where('file_hash', $image->file_hash)
            ->where('id', '!=', $image->id)
            ->exists();

        if (! $otherReferences) {
            Storage::disk('local')->delete($image->path);
        }

        $image->delete();
    }
}
