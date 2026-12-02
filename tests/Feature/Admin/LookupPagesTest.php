<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookupPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_and_units_can_be_renamed(): void
    {
        $user = User::factory()->salesman()->create();
        $category = Category::factory()->create(['name' => 'Sweets']);
        $unit = Unit::factory()->create(['name' => 'Dabba']);

        $this->actingAs($user)
            ->put(route('admin.lookups.categories.update', $category), ['name' => 'Confectionery'])
            ->assertRedirect(route('admin.lookups.index'));
        $this->actingAs($user)
            ->put(route('admin.lookups.units.update', $unit), ['name' => 'Box (Dabba)'])
            ->assertRedirect(route('admin.lookups.index'));

        $this->assertSame('Confectionery', $category->fresh()->name);
        $this->assertSame('Box (Dabba)', $unit->fresh()->name);
    }

    public function test_a_rename_cannot_duplicate_another_name_but_can_keep_its_own(): void
    {
        $user = User::factory()->salesman()->create();
        Category::factory()->create(['name' => 'Biscuits']);
        $category = Category::factory()->create(['name' => 'Sweets']);

        $this->actingAs($user)
            ->put(route('admin.lookups.categories.update', $category), ['name' => 'Biscuits'])
            ->assertSessionHasErrors(['name' => 'The name has already been taken.']);

        $this->actingAs($user)
            ->put(route('admin.lookups.categories.update', $category), ['name' => 'Sweets'])
            ->assertSessionHasNoErrors();
    }
}
