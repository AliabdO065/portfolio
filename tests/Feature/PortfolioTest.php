<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        $u = User::create(['name' => 'Owner', 'email' => uniqid().'@example.test', 'password' => 'FixtureOnly!2026']);
        $u->forceFill(['is_admin' => true])->save();
        $this->actingAs($u)->withSession(['session_version' => 1]);

        return $u;
    }

    private function data(array $overrides = []): array
    {
        return $overrides + ['title' => 'نموذج اختبار', 'excerpt' => 'وصف مختصر', 'project_type' => 'demo', 'status' => 'draft', 'sort_order' => 0];
    }

    private function project(array $changes = []): Project
    {
        return Project::create($changes + ['title' => 'Test project', 'slug' => 'test-project', 'excerpt' => 'Excerpt', 'body' => 'Body', 'url' => '', 'github_url' => '', 'status' => 'published', 'project_type' => 'demo']);
    }

    public function test_public_pages_and_seo_render(): void
    {
        foreach (['/', '/privacy', '/sitemap.xml', '/robots.txt', '/admin/login'] as $url) {
            $this->get($url)->assertOk();
        }$this->get('/')->assertSee('lang="ar"', false)->assertSee('application/ld+json')->assertSee('rel="canonical"', false);
    }

    public function test_guests_are_redirected_from_every_admin_area(): void
    {
        foreach (['/admin', '/admin/projects', '/admin/settings', '/admin/messages'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }$this->post('/admin/projects', $this->data())->assertRedirect('/admin/login');
    }

    public function test_non_admin_user_cannot_manage_content(): void
    {
        $u = User::create(['name' => 'Viewer', 'email' => 'viewer@example.test', 'password' => 'Password!2026']);
        $this->actingAs($u)->get('/admin')->assertForbidden();
        $this->post('/admin/projects', $this->data())->assertForbidden();
    }

    public function test_real_login_and_logout_use_framework_sessions(): void
    {
        $u = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'FixtureOnly!2026']);
        $u->forceFill(['is_admin' => true])->save();
        $this->post('/admin/login', ['email' => $u->email, 'password' => 'FixtureOnly!2026'])->assertRedirect('/admin')->assertSessionHas('session_version', 1);
        $this->assertAuthenticatedAs($u);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/admin/login', ['email' => 'unknown@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_owner_can_open_every_admin_page(): void
    {
        $this->admin();
        foreach (['/admin', '/admin/projects', '/admin/projects/create', '/admin/categories', '/admin/settings', '/admin/messages'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_quick_demo_creation_needs_only_name_and_description(): void
    {
        $this->admin();
        $this->post('/admin/projects', $this->data())->assertRedirect('/admin/projects');
        $p = Project::firstOrFail();
        $this->assertSame('نموذج-اختبار', $p->slug);
        $this->assertSame($p->excerpt, $p->body);
        $this->assertSame('demo', $p->project_type);
    }

    public function test_live_project_requires_a_valid_visit_link(): void
    {
        $this->admin();
        $this->post('/admin/projects', $this->data(['project_type' => 'live']))->assertSessionHasErrors('url');
        $this->post('/admin/projects', $this->data(['project_type' => 'live', 'url' => 'javascript:alert(1)']))->assertSessionHasErrors('url');
        $this->assertSame(0, Project::count());
        $this->post('/admin/projects', $this->data(['project_type' => 'live', 'url' => 'https://example.com/']))->assertRedirect('/admin/projects');
        $this->assertSame('live', Project::first()->project_type);
    }

    public function test_credential_urls_are_rejected(): void
    {
        $this->admin();
        $this->post('/admin/projects', $this->data(['url' => 'https://user:password@example.com']))->assertSessionHasErrors('url');
    }

    public function test_drafts_are_private_and_omitted_from_sitemap(): void
    {
        $p = $this->project(['status' => 'draft']);
        $this->get('/work/'.$p->slug)->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee($p->slug);
        $this->get('/')->assertDontSee($p->title);
    }

    public function test_published_project_has_details_live_link_and_metadata(): void
    {
        $p = $this->project(['project_type' => 'live', 'url' => 'https://example.com/', 'seo_title' => 'Special title', 'seo_description' => 'Special description']);
        $this->get('/work/'.$p->slug)->assertOk()->assertSee('Special title')->assertSee('Special description')->assertSee('https://example.com/')->assertSee('مشروع شغّال');
        $this->get('/sitemap.xml')->assertSee($p->slug);
    }

    public function test_project_can_be_updated_unfeatured_and_deleted(): void
    {
        $this->admin();
        $p = $this->project(['featured' => true]);
        $this->post('/admin/projects/'.$p->id, $this->data(['title' => 'Updated', 'slug' => $p->slug, 'featured' => 0, 'status' => 'published']))->assertRedirect('/admin/projects');
        $this->assertFalse($p->fresh()->featured);
        $this->assertSame('Updated', $p->fresh()->title);
        $this->post('/admin/projects/'.$p->id.'/delete')->assertRedirect('/admin/projects');
        $this->assertDatabaseMissing('projects', ['id' => $p->id]);
    }

    public function test_duplicate_slugs_are_not_accepted(): void
    {
        $this->admin();
        $p = $this->project();
        $this->post('/admin/projects', $this->data(['slug' => $p->slug]))->assertSessionHasErrors('slug');
    }

    public function test_project_images_are_saved_with_random_names(): void
    {
        Storage::fake('uploads');
        $this->admin();
        $file = UploadedFile::fake()->image('real-photo.jpg', 800, 600);
        $this->post('/admin/projects', $this->data(['image' => $file]))->assertRedirect('/admin/projects');
        $p = Project::first();
        $this->assertStringStartsWith('uploads/', $p->image);
        $this->assertStringNotContainsString('real-photo', $p->image);
        Storage::disk('uploads')->assertExists(basename($p->image));
    }

    public function test_svg_and_large_uploads_are_rejected(): void
    {
        $this->admin();
        $this->post('/admin/projects', $this->data(['image' => UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')]))->assertSessionHasErrors('image');
        $this->post('/admin/projects', $this->data(['image' => UploadedFile::fake()->image('large.jpg')->size(5000)]))->assertSessionHasErrors('image');
        $this->assertSame(0, Project::count());
    }

    public function test_categories_can_be_added_updated_and_deleted(): void
    {
        $this->admin();
        $this->post('/admin/categories', ['name' => 'تعليم', 'slug' => 'test-education', 'sort_order' => 2])->assertRedirect('/admin/categories');
        $c = Category::where('slug', 'test-education')->firstOrFail();
        $this->post('/admin/categories', ['id' => $c->id, 'name' => 'تعليم جديد', 'slug' => 'test-education', 'sort_order' => 1])->assertRedirect('/admin/categories');
        $this->assertSame('تعليم جديد', $c->fresh()->name);
        $this->post('/admin/categories/'.$c->id.'/delete')->assertRedirect('/admin/categories');
        $this->assertDatabaseMissing('categories', ['id' => $c->id]);
    }

    public function test_used_category_is_protected(): void
    {
        $this->admin();
        $c = Category::create(['name' => 'Used', 'slug' => 'used']);
        $this->project(['category_id' => $c->id]);
        $this->post('/admin/categories/'.$c->id.'/delete')->assertSessionHasErrors('category');
        $this->assertModelExists($c);
    }

    public function test_portrait_is_uploaded_and_shown_on_home(): void
    {
        Storage::fake('uploads');
        $this->admin();
        $this->post('/admin/settings', ['brand' => 'Owner Name', 'hero_title' => 'مرحبًا', 'hero_description' => 'نبذة شخصية', 'portrait' => UploadedFile::fake()->image('me.jpg', 600, 800)])->assertRedirect('/admin/settings');
        $path = DB::table('settings')->where('key', 'portrait')->value('value');
        Storage::disk('uploads')->assertExists(basename($path));
        $this->get('/')->assertOk()->assertSee('owner-portrait')->assertSee($path)->assertSee('Owner Name');
    }

    public function test_portrait_can_be_removed(): void
    {
        $this->admin();
        DB::table('settings')->updateOrInsert(['key' => 'portrait'], ['value' => 'uploads/old.jpg']);
        $this->post('/admin/settings', ['brand' => 'Owner', 'hero_title' => 'مرحبًا', 'hero_description' => 'نبذة', 'remove_portrait' => 1])->assertRedirect('/admin/settings');
        $this->assertSame('', DB::table('settings')->where('key', 'portrait')->value('value'));
    }

    public function test_profile_image_rejects_svg(): void
    {
        $this->admin();
        $this->post('/admin/settings', ['brand' => 'Owner', 'hero_title' => 'مرحبًا', 'hero_description' => 'نبذة', 'portrait' => UploadedFile::fake()->createWithContent('x.svg', '<svg></svg>')])->assertSessionHasErrors('portrait');
    }

    public function test_contact_is_stored_with_consent_and_admin_can_manage_it(): void
    {
        $this->post('/contact', ['name' => 'Visitor', 'email' => 'visitor@example.test', 'body' => 'Hello', 'consent' => 1])->assertRedirect('/#contact');
        $m = ContactMessage::firstOrFail();
        $this->admin();
        $this->get('/admin/messages')->assertSee('Visitor');
        $this->post('/admin/messages/'.$m->id.'/read')->assertRedirect('/admin/messages');
        $this->assertTrue($m->fresh()->is_read);
        $this->post('/admin/messages/'.$m->id.'/delete');
        $this->assertModelMissing($m);
    }

    public function test_contact_honeypot_and_missing_consent_are_rejected(): void
    {
        $this->post('/contact', ['name' => 'Bot', 'email' => 'bot@example.test', 'body' => 'Hello', 'website' => 'spam'])->assertSessionHasErrors(['website', 'consent']);
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_stored_html_is_escaped_in_public_and_admin_views(): void
    {
        $p = $this->project(['title' => '<script>window.bad=1</script>', 'body' => '<img src=x onerror=alert(1)>']);
        $this->get('/work/'.$p->slug)->assertDontSee('<script>window.bad=1</script>', false)->assertSee('&lt;script&gt;', false);
        $this->admin();
        $this->get('/admin/projects')->assertDontSee('<script>window.bad=1</script>', false);
    }

    public function test_password_change_invalidates_previous_sessions(): void
    {
        $u = $this->admin();
        $this->post('/admin/account', ['name' => 'Owner', 'email' => $u->email, 'current_password' => 'FixtureOnly!2026', 'password' => 'Changed!2026', 'password_confirmation' => 'Changed!2026'])->assertRedirect('/admin/settings');
        $this->assertTrue(Hash::check('Changed!2026', $u->fresh()->password));
        $this->withSession(['session_version' => 1])->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_account_changes_require_current_password(): void
    {
        $u = $this->admin();
        $this->post('/admin/account', ['name' => 'Owner', 'email' => $u->email, 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSame(1, $u->fresh()->session_version);
    }

    public function test_legacy_import_refuses_to_overwrite_active_data(): void
    {
        $this->artisan('portfolio:import-legacy')->expectsOutputToContain('Target must be empty')->assertExitCode(1);
    }

    public function test_private_source_and_admin_are_not_indexable(): void
    {
        $this->get('/storage/portfolio.sqlite')->assertNotFound();
        $this->get('/.env')->assertNotFound();
        $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/robots.txt')->assertSee('Disallow: /');
    }
}
