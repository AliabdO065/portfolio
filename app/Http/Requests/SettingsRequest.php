<?php

namespace App\Http\Requests;

use App\Support\Presentation;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        $rules = [];
        foreach (['brand' => 80, 'role' => 120, 'hero_title' => 180, 'hero_description' => 500, 'about' => 2000, 'services' => 1500, 'skills' => 700, 'seo_title' => 100, 'seo_description' => 300] as $key => $max) {
            $rules[$key] = [in_array($key, ['brand', 'hero_title', 'hero_description']) ? 'required' : 'nullable', 'string', 'max:'.$max];
        }
        $rules['email'] = 'nullable|email|max:200';
        foreach (['phone', 'whatsapp'] as $key) {
            $rules[$key] = ['nullable', 'string', 'max:40', 'regex:/^[+\d\s()-]{7,40}$/'];
        }
        foreach (['github', 'linkedin', 'instagram'] as $key) {
            $rules[$key] = ['nullable', 'string', 'max:500', function ($attribute, $value, $fail) {
                if (! Presentation::validUrl((string) $value)) {
                    $fail(__('راجع رابط التواصل.'));
                }
            }];
        }
        $rules['search_console'] = ['nullable', 'string', 'max:160', 'regex:/^[\w-]+$/'];
        $rules['portrait'] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=8000,max_height=8000';
        $rules['remove_portrait'] = 'nullable|boolean';

        foreach (['brand' => 80, 'role' => 120, 'hero_title' => 180, 'hero_description' => 500, 'about' => 2000, 'services' => 1500, 'skills' => 700, 'seo_title' => 100, 'seo_description' => 300] as $key => $max) {
            $rules[$key.'_en'] = 'nullable|string|max:'.$max;
        }

        return $rules;
    }
}
