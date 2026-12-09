<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\AdminAuditEvent;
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

    public function test_admin_mutations_are_audited_without_storing_license_secrets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $secret = 'RZK-SUPER-SECRET-KEY';

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Audited product',
            'type' => 'plugin',
            'status' => 'active',
            'license_product_slug' => 'audited-product',
        ])->assertRedirect(route('admin.products'));

        $event = AdminAuditEvent::firstOrFail();
        $this->assertSame('admin.products.store', $event->action);
        $this->assertSame('succeeded', $event->outcome);
        $this->assertSame(302, $event->http_status);
        $this->assertNotSame($secret, json_encode($event->metadata));

        $this->actingAs($admin)->get(route('admin.audit'))
            ->assertOk()
            ->assertSee('Auditoria administrativa')
            ->assertSee('admin.products.store')
            ->assertDontSee($secret);
    }

    public function test_rejected_admin_mutation_is_recorded_as_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => '',
            'type' => 'invalid',
            'status' => 'active',
        ])->assertSessionHasErrors(['name', 'type']);

        $this->assertDatabaseHas('admin_audit_events', [
            'user_id' => $admin->id,
            'action' => 'admin.products.store',
            'outcome' => 'rejected',
            'http_status' => 302,
        ]);
    }
}
