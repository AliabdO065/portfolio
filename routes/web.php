<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SettingsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'index'])->name('home');
Route::get('/work/{slug}', [PublicController::class, 'project'])->name('project');
Route::get('/privacy', [PublicController::class, 'privacy']);
Route::get('/sitemap.xml', [PublicController::class, 'sitemap']);
Route::get('/robots.txt', [PublicController::class, 'robots']);
Route::post('/contact', [PublicController::class, 'contact'])->middleware('throttle:contact');
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'form'])->name('login');
    Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:login');
});
Route::prefix('admin')->middleware(['auth', 'administrator'])->group(function () {
    Route::get('/', [DashboardController::class, 'index']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/create', [ProjectController::class, 'create']);
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->whereNumber('project');
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::post('/projects/{project}', [ProjectController::class, 'update'])->whereNumber('project');
    Route::post('/projects/{project}/delete', [ProjectController::class, 'destroy'])->whereNumber('project');
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::post('/categories/{category}/delete', [CategoryController::class, 'destroy'])->whereNumber('category');
    Route::get('/settings', [SettingsController::class, 'index']);
    Route::post('/settings', [SettingsController::class, 'update']);
    Route::post('/account', [SettingsController::class, 'account']);
    Route::get('/messages', [MessageController::class, 'index']);
    Route::post('/messages/{message}/read', [MessageController::class, 'read'])->whereNumber('message');
    Route::post('/messages/{message}/delete', [MessageController::class, 'destroy'])->whereNumber('message');
});

Route::post('/language', function (Request $request) {
    $data = $request->validate(['locale' => 'required|in:ar,en', 'return' => 'nullable|string|max:2000']);
    $return = $data['return'] ?? '/';
    if (! str_starts_with($return, '/') || str_starts_with($return, '//') || str_contains($return, '\\') || preg_match('/[\x00-\x1f\x7f]/', $return)) {
        $return = '/';
    }
    $request->session()->put('locale', $data['locale']);

    return redirect($return)->cookie('portfolio_language', $data['locale'], 525600, '/', null, $request->isSecure(), true, false, 'lax');
})->middleware('throttle:30,1')->name('language');
