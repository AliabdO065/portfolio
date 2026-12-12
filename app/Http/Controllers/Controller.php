<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function page(string $name, array $data = [], bool $admin = false, int $status = 200)
    {
        $content = view($name, $data)->render();

        return response()->view($admin ? 'admin-layout' : 'layout', $data + compact('content'), $status);
    }

    protected function success(string $url, ?string $message = null)
    {
        return redirect($url)->with('flash', ['success', $message ?? __('تم الحفظ بنجاح.')]);
    }
}
