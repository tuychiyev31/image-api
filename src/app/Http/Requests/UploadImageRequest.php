<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxSizeKb = (int) config('images.max_size_kb', 5120);

        return [
            'image' => [
                'required',
                'file',
                'mimes:jpeg,jpg,png',
                "max:{$maxSizeKb}",
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Image file is required.',
            'image.mimes' => 'Only JPEG and PNG images are allowed.',
            'image.max' => 'Image size must not exceed 5MB.',
        ];
    }
}
