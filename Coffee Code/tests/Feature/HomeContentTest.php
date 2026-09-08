<?php

namespace Tests\Feature;

use App\Models\{BeanMomentImage, MenuItem, SiteSetting, StoryStage, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_manager_can_upload_order_hide_replace_and_delete_images(): void
    {
        Storage::fake('public');
        $manager = User::factory()->create(['role' => 'manager', 'active' => true]);
        $stage = StoryStage::firstOrFail();
        $this->actingAs($manager)->post('/admin/content/bean-moment', [
            'alt_text' => 'Fresh beans', 'sort_order' => 4, 'active' => 1,
            'images' => [UploadedFile::fake()->image('beans.jpg', 1800, 1500), UploadedFile::fake()->image('cup.png', 600, 600)],
        ])->assertRedirect('/admin/content/bean-moment');
        $this->assertDatabaseCount('bean_moment_images', 2);
        [$first, $second] = BeanMomentImage::orderBy('sort_order')->get()->all();
        Storage::disk('public')->assertExists($first->image_path);
        $this->assertSame(5, $second->sort_order);
        $size = getimagesize(Storage::disk('public')->path($first->image_path));
        $this->assertSame(1400, $size[0]);
        $this->get('/')->assertSee('Fresh beans')->assertSee('data-story-pause', false);
        $this->get('/admin/content/bean-moment')->assertOk()->assertSee('image-preview');
        $this->get('/admin/content/bean-moment/'.$first->id.'/edit')->assertOk()->assertSee('Fresh beans');
        $old = $first->image_path;
        $this->put('/admin/content/bean-moment/'.$first->id, [
            'alt_text' => 'Hidden image', 'sort_order' => 1, 'image' => UploadedFile::fake()->image('new.webp', 500, 500),
        ])->assertRedirect();
        Storage::disk('public')->assertMissing($old);
        $this->get('/')->assertDontSee('Hidden image')->assertDontSee('data-story-pause', false);
        $this->delete('/admin/content/bean-moment/'.$second->id)->assertRedirect();
        Storage::disk('public')->assertMissing($second->image_path);
        $this->get('/')->assertSee('data-story-slide', false)->assertSee('data-story-pause', false);
    }

    public function test_image_uploads_require_authorization_and_safe_images(): void
    {
        Storage::fake('public');
        $this->post('/admin/content/bean-moment')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create(['role' => 'cashier', 'active' => true]))->post('/admin/content/bean-moment')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => true]))->post('/admin/content/bean-moment', [
            'alt_text' => 'Invalid', 'sort_order' => 0, 'images' => [UploadedFile::fake()->create('script.svg', 5, 'image/svg+xml')],
        ])->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('bean_moment_images', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_whatsapp_is_sanitized_and_missing_number_has_no_button(): void
    {
        SiteSetting::put('whatsapp', '00 961 (70) 123-456');
        $this->get('/')->assertSee('https://wa.me/96170123456?text=', false);
        SiteSetting::put('whatsapp', '');
        $this->get('/')->assertDontSee('class="whatsapp-float"', false);
    }

    public function test_unavailable_bites_cannot_be_added_and_inactive_bites_are_hidden(): void
    {
        $item = MenuItem::whereHas('category', fn ($q) => $q->where('slug', 'fresh-bites'))->firstOrFail();
        $item->update(['available' => false]);
        $this->get('/')->assertDontSee('data-add-item data-id="'.$item->id.'"', false);
        $item->update(['active' => false]);
        $this->get('/')->assertDontSee($item->name);
    }
}
