<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function user(string $role): User
    {
        return User::where('email', "{$role}@restaurant.test")->firstOrFail();
    }

    /** @return array<string, mixed> */
    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'restaurant_name' => 'Tandoor House',
            'phone' => '9123456789',
            'gstin' => '29abcde1234f1z5',
            'pincode' => '560001',
            'gst_rate' => '18',
            'service_charge_rate' => '0',
            'currency_symbol' => '₹',
            'invoice_prefix' => 'TH',
        ], $overrides);
    }

    public function test_owner_can_view_settings_page(): void
    {
        $this->actingAs($this->user('owner'))
            ->get('/settings')
            ->assertOk()
            ->assertSee('Spice Garden Restaurant');
    }

    public function test_other_roles_cannot_access_settings(): void
    {
        foreach (['manager', 'waiter', 'kitchen', 'cashier'] as $role) {
            $this->actingAs($this->user($role))->get('/settings')->assertForbidden();
            $this->actingAs($this->user($role))->put('/settings', $this->validPayload())->assertForbidden();
        }
    }

    public function test_owner_can_update_settings_and_logo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->user('owner'))
            ->put('/settings', $this->validPayload(['logo' => UploadedFile::fake()->image('logo.png', 200, 200)]))
            ->assertRedirect('/settings')
            ->assertSessionHasNoErrors();

        $this->assertSame('Tandoor House', setting('restaurant_name'));
        $this->assertSame('29ABCDE1234F1Z5', setting('gstin'));
        $this->assertSame(9.0, setting()->cgstRate());
        $this->assertSame(9.0, setting()->sgstRate());
        Storage::disk('public')->assertExists(setting('logo_path'));

        // Restaurant name now shows in the layout
        $this->get('/dashboard')->assertSee('Tandoor House');
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $this->actingAs($this->user('owner'))
            ->put('/settings', $this->validPayload([
                'restaurant_name' => '',
                'gstin' => 'INVALID',
                'phone' => '12345',
                'gst_rate' => '50',
                'pincode' => '12',
            ]))
            ->assertSessionHasErrors(['restaurant_name', 'gstin', 'phone', 'gst_rate', 'pincode']);

        $this->assertSame('Spice Garden Restaurant', setting('restaurant_name'));
    }

    public function test_owner_can_remove_logo(): void
    {
        Storage::fake('public');
        $owner = $this->user('owner');

        $this->actingAs($owner)->put('/settings', $this->validPayload(['logo' => UploadedFile::fake()->image('a.png')]));
        $path = setting('logo_path');

        $this->actingAs($owner)->put('/settings', $this->validPayload(['remove_logo' => '1']));

        $this->assertNull(setting('logo_path'));
        Storage::disk('public')->assertMissing($path);
    }
}
