<?php

namespace Tests\Feature;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuTest extends TestCase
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

    public function test_menu_is_seeded(): void
    {
        $this->assertSame(6, MenuCategory::count());
        $this->assertGreaterThan(20, MenuItem::count());
    }

    public function test_owner_and_manager_can_view_and_filter_menu(): void
    {
        foreach (['owner', 'manager'] as $role) {
            $this->actingAs($this->user($role))
                ->get('/menu/items?type=veg&search=Paneer')
                ->assertOk()
                ->assertSee('Paneer Tikka')
                ->assertDontSee('Butter Chicken');

            $this->get('/menu/categories')->assertOk()->assertSee('Starters');
        }
    }

    public function test_kitchen_can_view_and_toggle_but_not_edit(): void
    {
        $kitchen = $this->user('kitchen');
        $item = MenuItem::where('name', 'Butter Naan')->first();

        $this->actingAs($kitchen)->get('/menu/items')->assertOk()->assertDontSee('+ Add item');
        $this->actingAs($kitchen)->patch("/menu/items/{$item->id}/availability")->assertRedirect();
        $this->assertFalse($item->fresh()->is_available);

        $this->actingAs($kitchen)->get("/menu/items/{$item->id}/edit")->assertForbidden();
        $this->actingAs($kitchen)->delete("/menu/items/{$item->id}")->assertForbidden();
        $this->actingAs($kitchen)->get('/menu/categories')->assertForbidden();
    }

    public function test_waiter_and_cashier_cannot_manage_menu(): void
    {
        $item = MenuItem::first();

        foreach (['waiter', 'cashier'] as $role) {
            $this->actingAs($this->user($role))->get('/menu/items')->assertForbidden();
            $this->actingAs($this->user($role))->patch("/menu/items/{$item->id}/availability")->assertForbidden();
            $this->actingAs($this->user($role))->post('/menu/categories', ['name' => 'X'])->assertForbidden();
            $this->actingAs($this->user($role))->delete('/menu/categories/'.MenuCategory::first()->id)->assertForbidden();
        }
    }

    public function test_manager_can_create_update_and_delete_item_with_image(): void
    {
        Storage::fake('public');
        $manager = $this->user('manager');
        $category = MenuCategory::where('name', 'Starters')->first();

        $this->actingAs($manager)->post('/menu/items', [
            'menu_category_id' => $category->id,
            'name' => 'Hara Bhara Kebab',
            'price' => '199.50',
            'food_type' => 'veg',
            'is_available' => '1',
            'image' => UploadedFile::fake()->image('kebab.jpg'),
        ])->assertRedirect('/menu/items')->assertSessionHasNoErrors();

        $item = MenuItem::where('name', 'Hara Bhara Kebab')->firstOrFail();
        $this->assertSame('199.50', $item->price);
        Storage::disk('public')->assertExists($item->image_path);
        $oldImage = $item->image_path;

        $this->actingAs($manager)->put("/menu/items/{$item->id}", [
            'menu_category_id' => $category->id,
            'name' => 'Hara Bhara Kebab',
            'price' => '210',
            'food_type' => 'veg',
            'remove_image' => '1',
        ])->assertRedirect('/menu/items')->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame('210.00', $item->price);
        $this->assertFalse($item->is_available); // unchecked checkbox
        $this->assertNull($item->image_path);
        Storage::disk('public')->assertMissing($oldImage);

        $this->actingAs($manager)->delete("/menu/items/{$item->id}")->assertRedirect('/menu/items');
        $this->assertSoftDeleted($item);
    }

    public function test_item_validation(): void
    {
        $category = MenuCategory::where('name', 'Starters')->first();

        $this->actingAs($this->user('owner'))->post('/menu/items', [
            'menu_category_id' => $category->id,
            'name' => 'Paneer Tikka', // duplicate in same category
            'price' => '-5',
            'food_type' => 'vegan',
        ])->assertSessionHasErrors(['name', 'price', 'food_type']);
    }

    public function test_category_crud_and_delete_protection(): void
    {
        $owner = $this->user('owner');

        $this->actingAs($owner)->post('/menu/categories', ['name' => 'Chinese', 'sort_order' => 7, 'is_active' => '1'])
            ->assertRedirect('/menu/categories');
        $chinese = MenuCategory::where('name', 'Chinese')->firstOrFail();

        $this->actingAs($owner)->post('/menu/categories', ['name' => 'Chinese'])->assertSessionHasErrors('name');

        $this->actingAs($owner)->put("/menu/categories/{$chinese->id}", ['name' => 'Indo-Chinese', 'sort_order' => 7])
            ->assertRedirect('/menu/categories');
        $this->assertSame('Indo-Chinese', $chinese->fresh()->name);
        $this->assertFalse($chinese->fresh()->is_active);

        // Category with items cannot be deleted
        $starters = MenuCategory::where('name', 'Starters')->first();
        $this->actingAs($owner)->delete("/menu/categories/{$starters->id}")->assertSessionHas('error');
        $this->assertModelExists($starters);

        $this->actingAs($owner)->delete("/menu/categories/{$chinese->id}")->assertRedirect('/menu/categories');
        $this->assertModelMissing($chinese);
    }
}
