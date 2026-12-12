<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingsRequest;
use App\Services\ImageUpload;
use App\Support\ContentRepository;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function index(Request $r)
    {
        return $this->page('admin.settings', ['user' => $r->user()->only(['id', 'name', 'email'])], true);
    }

    public function update(SettingsRequest $r, ContentRepository $repo, ImageUpload $images)
    {
        $data = $r->safe()->except(['portrait', 'remove_portrait']);
        if ($r->boolean('remove_portrait')) {
            $data['portrait'] = '';
        }if ($r->hasFile('portrait')) {
            $data['portrait'] = $images->store($r->file('portrait'));
        }$repo->saveSettings($data);

        return $this->success('/admin/settings', __('اتحفظت إعداداتك وصورتك.'));
    }

    public function account(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:120', 'email' => ['required', 'email', 'max:200', Rule::unique('users')->ignore($r->user()->id)], 'current_password' => 'required|current_password', 'password' => ['nullable', 'confirmed', 'max:72', Password::min(10)->letters()->numbers()]]);
        $u = $r->user();
        $u->name = $data['name'];
        $u->email = $data['email'];
        if (! empty($data['password'])) {
            $u->password = $data['password'];
        }$u->session_version++;
        $u->save();
        $r->session()->regenerate();
        $r->session()->put('session_version', $u->session_version);

        return $this->success('/admin/settings', __('اتحدثت بيانات الدخول واتلغت الجلسات القديمة.'));
    }
}
