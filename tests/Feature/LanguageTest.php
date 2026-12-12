<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): void
    {
        $u = User::create(['name' => 'Owner', 'email' => 'bilingual@example.test', 'password' => 'FixtureOnly!2026']);
        $u->is_admin = true;
        $u->save();
        $this->actingAs($u)->withSession(['session_version' => 1, 'locale' => 'en']);
    }

    public function test_language_switch_preserves_clean_url_and_session(): void
    {
        $this->post('/language', ['locale' => 'en', 'return' => '/privacy'])->assertRedirect('/privacy')->assertSessionHas('locale', 'en')->assertCookie('portfolio_language', 'en');
        $this->get('/privacy')->assertOk()->assertSee('lang="en"', false)->assertSee('dir="ltr"', false)->assertSee('Your privacy matters.')->assertHeader('Content-Language', 'en');
        $this->post('/language', ['locale' => 'ar', 'return' => '/'])->assertRedirect('/');
        $this->get('/')->assertSee('dir="rtl"', false);
    }

    public function test_language_return_cannot_redirect_outside_the_site(): void
    {
        foreach (['//evil.example', 'https://evil.example', '/\\evil.example'] as $url) {
            $this->post('/language', ['locale' => 'en', 'return' => $url])->assertRedirect('/');
        }$this->post('/language', ['locale' => 'de'])->assertSessionHasErrors('locale');
    }

    public function test_english_home_and_dashboard_are_translated(): void
    {
        $this->withSession(['locale' => 'en'])->get('/')->assertOk()->assertSee('My Work')->assertSee('Explore my work')->assertSee('Business websites')->assertDontSee('شوف أعمالي');
        $this->admin();
        foreach (['/admin', '/admin/projects', '/admin/categories', '/admin/settings', '/admin/messages'] as $url) {
            $this->get($url)->assertOk()->assertSee('lang="en"', false)->assertDontSee('نظرة عامة');
        }
    }

    public function test_project_translation_is_rendered_without_changing_arabic(): void
    {
        $p = Project::create(['title' => 'مشروع عربي', 'slug' => 'bilingual', 'excerpt' => 'وصف عربي', 'body' => 'نص عربي', 'url' => '', 'github_url' => '', 'project_type' => 'demo', 'status' => 'published', 'translations' => ['en' => ['title' => 'English project', 'excerpt' => 'English summary', 'body' => 'English story']]]);
        $this->withSession(['locale' => 'en'])->get('/work/bilingual')->assertOk()->assertSee('English project')->assertSee('English story')->assertDontSee('نص عربي');
        $this->assertSame('مشروع عربي', $p->fresh()->title);
        $this->withSession(['locale' => 'ar'])->get('/work/bilingual')->assertSee('نص عربي');
    }

    public function test_english_fields_are_saved_from_the_dashboard(): void
    {
        $this->admin();
        $this->post('/admin/projects', ['title' => 'مشروع', 'excerpt' => 'وصف', 'title_en' => 'English work', 'excerpt_en' => 'English summary', 'project_type' => 'demo', 'status' => 'published'])->assertRedirect('/admin/projects');
        $p = Project::where('title', 'مشروع')->firstOrFail();
        $this->assertSame('English work', $p->translations['en']['title']);
        $this->post('/admin/settings', ['brand' => 'اسمي', 'hero_title' => 'مرحبًا', 'hero_description' => 'نبذة', 'brand_en' => 'My Name', 'hero_description_en' => 'My introduction'])->assertRedirect('/admin/settings');
        $this->assertDatabaseHas('settings', ['key' => 'brand', 'value' => 'اسمي']);
        $this->assertDatabaseHas('settings', ['key' => 'brand_en', 'value' => 'My Name']);
    }

    public function test_english_category_names_are_editable(): void
    {
        $this->admin();
        $this->post('/admin/categories', ['name' => 'تصنيف', 'name_en' => 'Category', 'slug' => 'translated-category', 'sort_order' => 1])->assertRedirect('/admin/categories');
        $this->assertSame('Category', Category::where('slug', 'translated-category')->value('name_en'));
    }

    public function test_default_content_fallback_handles_browser_line_endings(): void
    {
        $data = json_decode(file_get_contents(resource_path('data/initial.json')), true);
        DB::table('settings')->where('key', 'services_en')->delete();
        DB::table('settings')->where('key', 'services')->update(['value' => str_replace("\n", "\r\n", $data['settings']['services'])]);
        $this->withSession(['locale' => 'en'])->get('/')->assertOk()->assertSee('Business websites')->assertDontSee('حضور واضح لنشاطك');
    }
}
