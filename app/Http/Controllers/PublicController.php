<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Support\ContentRepository;
use App\Support\Presentation;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function index(ContentRepository $repo)
    {
        return $this->page('home', ['projects' => $repo->projects(), 'categories' => Category::orderBy('sort_order')->orderBy('id')->get()->toArray()]);
    }

    public function project(string $slug, ContentRepository $repo)
    {
        $p = Project::published()->where('slug', $slug)->firstOrFail()->toArray();
        $category = Category::find($p['category_id']);
        $p['category'] = $category?->name;
        $p['category_en'] = $category?->name_en;
        $p = Presentation::localized($p);

        return $this->page('project', ['project' => $p, 'related' => array_slice(array_filter($repo->projects(), fn ($v) => $v['id'] !== $p['id']), 0, 2)]);
    }

    public function privacy()
    {
        return $this->page('privacy');
    }

    public function contact(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:200', 'service' => 'nullable|string|max:120', 'body' => 'required|string|max:4000', 'consent' => 'accepted', 'website' => 'prohibited']);
        ContactMessage::create(collect($data)->only(['name', 'email', 'service', 'body'])->map(fn ($v) => $v ?? '')->all());

        return $this->success('/#contact', __('رسالتك وصلت لصندوق التواصل.'));
    }

    public function sitemap()
    {
        return response()->view('sitemap', ['projects' => Project::published()->select('slug', 'updated_at')->get()])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots()
    {
        return response(app()->environment('production') ? "User-agent: *\nAllow: /\nDisallow: /admin\nSitemap: ".rtrim(config('app.url'), '/')."/sitemap.xml\n" : "User-agent: *\nDisallow: /\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
