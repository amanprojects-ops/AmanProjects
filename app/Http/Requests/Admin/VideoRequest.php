<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $videoId = $this->route('video') ? $this->route('video')->id : null;

        return [
            'service_id'       => 'nullable|exists:services,id',
            'title'            => 'required|string|max:300',
            'slug'             => 'nullable|string|max:320|unique:videos,slug,' . $videoId,
            'description'      => 'nullable|string|max:5000',
            'youtube_id'       => 'required|string|max:255',
            'thumbnail'        => 'nullable|image|max:4096',
            'duration'         => 'nullable|string|max:20',
            'is_featured'      => 'nullable|boolean',
            'is_active'        => 'nullable|boolean',
            'sort_order'       => 'nullable|integer|min:0',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:1000',
        ];
    }
}
