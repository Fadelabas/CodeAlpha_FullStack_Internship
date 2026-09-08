<?php

namespace Tests\Feature;

use App\Models\GalleryItem;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoffeeCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_are_accessible(): void
    {
        foreach (['/', '/menu', '/our-story', '/gallery', '/visit-us', '/contact', '/sitemap.xml'] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_admin_routes_redirect_guests_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/menu-items')->assertRedirect('/admin/login');
    }

    public function test_active_admin_can_login_and_logout(): void
    {
        $user = User::factory()->create(['password' => Hash::make('CorrectHorseBattery1!'), 'role' => 'admin', 'active' => true]);
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'CorrectHorseBattery1!'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_invalid_and_inactive_login_are_rejected_with_generic_message(): void
    {
        $active = User::factory()->create(['password' => Hash::make('CorrectHorseBattery1!'), 'role' => 'admin']);
        $inactive = User::factory()->create(['password' => Hash::make('CorrectHorseBattery1!'), 'role' => 'admin', 'active' => false]);
        $this->post('/admin/login', ['email' => $active->email, 'password' => 'wrong-password'])->assertSessionHasErrors(['email' => 'The provided credentials are invalid.']);
        $this->post('/admin/login', ['email' => $inactive->email, 'password' => 'CorrectHorseBattery1!'])->assertSessionHasErrors(['email' => 'The provided credentials are invalid.']);
        $this->assertGuest();
    }

    public function test_inactive_authenticated_admin_loses_access(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'active' => false]))->get('/admin')->assertForbidden();
    }

    public function test_login_is_throttled(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/admin/login', ['email' => 'missing@example.com', 'password' => 'incorrect-password']);
        }
        $this->post('/admin/login', ['email' => 'missing@example.com', 'password' => 'incorrect-password'])->assertTooManyRequests();
    }

    public function test_non_admin_and_editor_cannot_enter_admin(): void
    {
        foreach (['customer', 'editor'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'active' => true]))->get('/admin')->assertForbidden();
        }
    }

    public function test_category_validation_and_dependency_protection(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/menu-categories', ['name' => 'Tea', 'slug' => 'tea', 'sort_order' => 9, 'active' => 1])->assertRedirect('/admin/menu-categories');
        $this->assertDatabaseHas('menu_categories', ['slug' => 'tea']);
        $this->actingAs($admin)->post('/admin/menu-categories', ['name' => '', 'slug' => 'bad slug'])->assertSessionHasErrors(['name', 'slug', 'sort_order']);
        $category = MenuCategory::whereHas('items')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.menu-categories.destroy', $category))->assertSessionHasErrors('category');
    }

    public function test_menu_item_authorization_price_and_upload_validation(): void
    {
        Storage::fake('public');
        $category = MenuCategory::firstOrFail();
        $base = ['menu_category_id' => $category->id, 'name' => 'Photo Drink', 'slug' => 'photo-drink', 'price' => '5.00', 'sort_order' => 1, 'available' => 1, 'active' => 1];
        $this->post('/admin/menu-items', $base)->assertRedirect('/admin/login');
        $this->actingAs($this->admin())->post('/admin/menu-items', $base + ['image' => UploadedFile::fake()->image('drink.jpg', 600, 600)])->assertRedirect('/admin/menu-items');
        $path = MenuItem::where('slug', 'photo-drink')->value('image_path');
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
        $this->actingAs($this->admin())->post('/admin/menu-items', array_merge($base, ['slug' => 'bad-price', 'price' => '-1.005']))->assertSessionHasErrors('price');
        $this->actingAs($this->admin())->post('/admin/menu-items', array_merge($base, ['slug' => 'unsafe', 'image' => UploadedFile::fake()->create('payload.php', 20, 'application/x-php')]))->assertSessionHasErrors('image');
    }

    public function test_gallery_create_requires_image_without_database_exception(): void
    {
        $this->actingAs($this->admin())->post('/admin/content/gallery', ['alt_text' => 'Counter area', 'caption' => 'Inside', 'sort_order' => 1, 'active' => 1])->assertRedirect()->assertSessionHasErrors('image');
        $this->assertDatabaseMissing('gallery_items', ['alt_text' => 'Counter area']);
    }

    public function test_gallery_update_keeps_existing_image_when_omitted(): void
    {
        $gallery = GalleryItem::firstOrFail();
        $original = $gallery->image_path;
        $this->actingAs($this->admin())->put('/admin/content/gallery/'.$gallery->id, ['alt_text' => 'Updated safe alt text', 'caption' => 'Updated', 'sort_order' => 2, 'active' => 1])->assertRedirect('/admin/content/gallery');
        $this->assertSame($original, $gallery->fresh()->image_path);
    }

    public function test_gallery_rejects_invalid_and_excessive_dimension_images(): void
    {
        $base = ['alt_text' => 'Gallery image', 'sort_order' => 1, 'active' => 1];
        $this->actingAs($this->admin())->post('/admin/content/gallery', $base + ['image' => UploadedFile::fake()->create('image.php', 20, 'application/x-php')])->assertSessionHasErrors('image');
        $this->actingAs($this->admin())->post('/admin/content/gallery', $base + ['image' => UploadedFile::fake()->image('huge.jpg', 6001, 300)])->assertSessionHasErrors('image');
    }

    public function test_contact_validation_storage_honeypot_and_rate_limit(): void
    {
        $this->post('/contact', ['rating' => 5, 'name' => 'A', 'feedback' => 'short'])->assertSessionHasErrors('feedback');
        $this->post('/contact', ['rating' => 5, 'name' => 'Maya', 'email' => 'maya@example.com', 'feedback' => 'I would like to ask about a group visit.'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('testimonials', ['email' => 'maya@example.com']);
        $this->post('/contact', ['rating' => 5, 'name' => 'Bot', 'feedback' => 'This is long enough to validate.', 'website' => 'spam.example'])->assertSessionHasErrors();
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->post('/contact', ['rating' => 5, 'name' => 'Guest', 'feedback' => 'A valid extra contact message.']);
        }
        $this->post('/contact', ['rating' => 5, 'name' => 'Guest', 'feedback' => 'One request too many for the limit.'])->assertTooManyRequests();
    }

    public function test_unavailable_item_has_no_order_control(): void
    {
        $item = MenuItem::firstOrFail();
        $item->update(['available' => false]);
        $this->get('/menu')->assertOk()->assertSee('Unavailable')->assertDontSee('data-id="'.$item->id.'"', false);
    }

    public function test_admin_can_update_home_content_without_replacing_media(): void
    {
        $oldHero = SiteSetting::where('key', 'hero_image')->value('value');
        $payload = array_merge($this->settingsPayload(), ['hero_headline' => 'A precise updated headline.']);
        $this->actingAs($this->admin())->put('/admin/settings', $payload)->assertSessionHasNoErrors();
        $this->assertSame('A precise updated headline.', SiteSetting::where('key', 'hero_headline')->value('value'));
        $this->assertSame($oldHero, SiteSetting::where('key', 'hero_image')->value('value'));
    }

    public function test_home_media_and_settings_authorization_are_enforced(): void
    {
        $payload = $this->settingsPayload();
        $this->put('/admin/settings', $payload)->assertRedirect('/admin/login');
        $payload['hero_image'] = UploadedFile::fake()->create('hero.php', 10, 'application/x-php');
        $this->actingAs($this->admin())->put('/admin/settings', $payload)->assertSessionHasErrors('hero_image');
    }

    public function test_admin_creation_command_validates_and_hashes_password(): void
    {
        $this->artisan('admin:create', ['--name' => 'Command Admin', '--email' => 'command@example.com'])
            ->expectsQuestion('Password (minimum 12 characters)', 'LongCommandPassword!1')
            ->expectsQuestion('Confirm password', 'LongCommandPassword!1')
            ->expectsOutput('Administrator is ready.')
            ->assertSuccessful();

        $user = User::where('email', 'command@example.com')->firstOrFail();
        $this->assertSame('admin', $user->role);
        $this->assertTrue($user->active);
        $this->assertTrue(Hash::check('LongCommandPassword!1', $user->password));
        $this->assertNotSame('LongCommandPassword!1', $user->password);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'active' => true]);
    }

    private function settingsPayload(): array
    {
        return [
            'business_name' => 'Coffee Code', 'short_name' => 'C&C', 'tagline' => 'Precision in every cup',
            'phone' => '+961 70 000 000', 'whatsapp' => '+961 70 000 000', 'instagram' => 'coffee.code_cafe',
            'address' => 'Ferzoul, Zahle, Lebanon', 'opening_hours' => 'Open Daily — 7:00 AM to 12:00 AM',
            'directions_url' => 'https://maps.google.com/?q=Ferzoul', 'footer_copy' => 'Coffee Code',
            'seo_title' => 'Coffee Code in Zahle', 'seo_description' => 'Coffee Code coffee shop in Ferzoul, Zahle, Lebanon, open daily.',
            'hero_eyebrow' => 'COFFEE CODE · FERZOUL, ZAHLE', 'hero_headline' => 'Precision in Every Cup.',
            'hero_copy' => 'Fresh bites, signature drinks and carefully crafted coffee.',
            'hero_cta_primary_label' => 'Explore Menu', 'hero_cta_primary_url' => '/menu',
            'hero_cta_secondary_label' => 'Visit Coffee Code', 'hero_cta_secondary_url' => '/visit-us',
            'signature_heading' => 'Signatures, precisely made.', 'signature_copy' => 'Four favourites. One ritual.',
        ];
    }
}
