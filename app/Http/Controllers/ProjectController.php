<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Models\Category;
use App\Models\Project;
use App\Services\ImageUpload;
use App\Support\ContentRepository;

class ProjectController extends Controller
{
    public function index(ContentRepository $repo)
    {
        return $this->page('admin.projects', ['projects' => $repo->projects(false)], true);
    }

    public function create()
    {
        return $this->page('admin.project-form', ['project' => null, 'categories' => Category::orderBy('sort_order')->get()->toArray()], true);
    }

    public function edit(Project $project)
    {
        return $this->page('admin.project-form', ['project' => $project->toArray(), 'categories' => Category::orderBy('sort_order')->get()->toArray()], true);
    }

    public function store(ProjectRequest $r, ImageUpload $images)
    {
        return $this->persist($r, $images, new Project);
    }

    public function update(ProjectRequest $r, ImageUpload $images, Project $project)
    {
        return $this->persist($r, $images, $project);
    }

    private function persist(ProjectRequest $r, ImageUpload $images, Project $p)
    {
        $data = $r->safe()->except(['image', 'remove_image']);
        $translations = $p->translations ?? [];
        foreach (['title', 'excerpt', 'body', 'client', 'location', 'image_alt', 'seo_title', 'seo_description'] as $key) {
            if ($r->has($key.'_en')) {
                $translations['en'][$key] = $data[$key.'_en'] ?? '';
            }unset($data[$key.'_en']);
        }
        $data['translations'] = $translations;

        foreach (['client', 'location', 'year', 'technologies', 'url', 'github_url', 'image_alt', 'seo_title', 'seo_description'] as $key) {
            $data[$key] = $data[$key] ?? '';
        }$data['body'] = ($data['body'] ?? '') ?: $data['excerpt'];
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['image'] = $r->boolean('remove_image') ? '' : ($p->image ?? '');
        if ($r->hasFile('image')) {
            $data['image'] = $images->store($r->file('image'));
        }$p->fill($data)->save();

        return $this->success('/admin/projects', __('اتحفظ المشروع بنجاح.'));
    }

    public function destroy(Project $project)
    {
        $project->delete();

        return $this->success('/admin/projects', __('اتحذف المشروع.'));
    }
}
