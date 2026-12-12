<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\Presentation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return $this->page('admin.categories', ['categories' => Category::withCount('projects')->orderBy('sort_order')->get()->map(fn ($c) => $c->toArray() + ['project_count' => $c->projects_count])->all()], true);
    }

    public function store(Request $r)
    {
        $id = $r->integer('id');
        $category = $id ? Category::findOrFail($id) : new Category;
        $r->merge(['slug' => Presentation::slug(is_string($r->input('slug')) && $r->input('slug') !== '' ? $r->input('slug') : (is_string($r->input('name')) ? $r->input('name') : ''))]);
        $data = $r->validate(['name' => 'required|string|max:80', 'name_en' => 'nullable|string|max:80', 'slug' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($category->id)], 'sort_order' => 'required|integer|min:0|max:9999']);
        $category->fill($data)->save();

        return $this->success('/admin/categories');
    }

    public function destroy(Category $category)
    {
        if ($category->projects()->exists()) {
            return back()->withErrors(['category' => __('التصنيف مرتبط بمشروع. انقل المشروع لتصنيف تاني الأول.')]);
        }$category->delete();

        return $this->success('/admin/categories', __('اتحذف التصنيف.'));
    }
}
