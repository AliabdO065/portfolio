<?php

namespace App\Http\Requests;

use App\Support\Presentation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Presentation::slug(is_string($this->input('slug')) && $this->input('slug') !== '' ? $this->input('slug') : (is_string($this->input('title')) ? $this->input('title') : '')), 'featured' => $this->boolean('featured'), 'remove_image' => $this->boolean('remove_image')]);
    }

    public function rules(): array
    {
        $rules = ['title' => 'required|string|max:180', 'slug' => ['required', 'string', 'max:160', Rule::unique('projects')->ignore($this->route('project'))], 'excerpt' => 'required|string|max:350', 'body' => 'nullable|string|max:12000', 'category_id' => 'nullable|integer|exists:categories,id', 'project_type' => 'required|in:live,demo', 'status' => 'required|in:draft,published', 'featured' => 'boolean', 'sort_order' => 'nullable|integer|min:0|max:9999', 'year' => ['nullable', 'regex:/^(19|20)\d{2}$/'], 'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=8000,max_height=8000', 'remove_image' => 'boolean'];
        foreach (['client' => 120, 'location' => 100, 'technologies' => 350, 'image_alt' => 250, 'seo_title' => 100, 'seo_description' => 300] as $key => $max) {
            $rules[$key] = 'nullable|string|max:'.$max;
        }
        foreach (['url', 'github_url'] as $key) {
            $rules[$key] = [($key === 'url' ? 'required_if:project_type,live' : 'nullable'), 'nullable', 'string', 'max:1000', function ($attribute, $value, $fail) {
                if (! Presentation::validUrl((string) $value)) {
                    $fail(__('الرابط لازم يكون http أو https بدون بيانات دخول.'));
                }
            }];
        }

        foreach (['title' => 180, 'excerpt' => 350, 'body' => 12000, 'client' => 120, 'location' => 100, 'image_alt' => 250, 'seo_title' => 100, 'seo_description' => 300] as $key => $max) {
            $rules[$key.'_en'] = 'nullable|string|max:'.$max;
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['url.required_if' => __('المشروع الشغّال محتاج رابط زيارة.'), 'image.image' => __('ارفع صورة JPG أو PNG أو WebP، بدون SVG.'), 'image.mimes' => __('الصيغ المسموحة JPG وPNG وWebP فقط.'), 'image.max' => __('حجم الصورة لا يزيد عن ٤ ميجابايت.'), 'slug.unique' => __('الرابط المختصر مستخدم في مشروع تاني.')];
    }
}
