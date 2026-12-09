<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_creation_page_renders_inside_the_admin_layout_without_raw_blade_directives(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Cadastrar produto')
            ->assertSee('class="form-grid"', false)
            ->assertSee('class="side"', false)
            ->assertDontSee('@endsection');
    }

    public function test_release_publication_has_a_separate_page_for_the_selected_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::create([
            'slug' => 'dooplay-prime',
            'license_product_slug' => 'dooplay-prime',
            'type' => 'theme',
            'name' => 'Dooplay Prime',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.releases.create', $product))
            ->assertOk()
            ->assertSee('Publicar versão')
            ->assertSee('Dooplay Prime')
            ->assertSee('name="package"', false)
            ->assertDontSee('@endsection');
    }
}
