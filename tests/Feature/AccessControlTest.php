<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesPosData;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use MakesPosData, RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/pos')->assertRedirect(route('login'));
        $this->get('/products')->assertRedirect(route('login'));
    }

    public function test_cashier_can_use_register_but_not_admin_areas(): void
    {
        $cashier = $this->makeUser(Role::Cashier);

        $this->actingAs($cashier)->get('/pos')->assertOk();
        $this->actingAs($cashier)->get('/products')->assertOk();            // read-only
        $this->actingAs($cashier)->get('/products/create')->assertForbidden();
        $this->actingAs($cashier)->get('/users')->assertForbidden();
        $this->actingAs($cashier)->get('/reports/sales')->assertForbidden();
        $this->actingAs($cashier)->get('/audit-logs')->assertForbidden();
        $this->actingAs($cashier)->post('/inventory/restock-low')->assertForbidden();
    }

    public function test_admin_can_reach_every_module(): void
    {
        $admin = $this->makeUser(Role::Admin);

        foreach (['/pos', '/products', '/categories', '/inventory', '/inventory/movements', '/sales', '/users', '/audit-logs', '/profile'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get('/reports/sales?from=2026-01-01&to=2026-12-31')->assertOk();
        $this->actingAs($admin)->get('/reports/inventory')->assertOk();
    }

    public function test_deactivated_account_cannot_sign_in(): void
    {
        $user = $this->makeUser(Role::Cashier, ['is_active' => false]);

        $this->post('/login', ['login' => $user->email, 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_sign_in_works_with_employee_id(): void
    {
        $user = $this->makeUser(Role::Cashier, ['employee_id' => '77777']);

        $this->post('/login', ['login' => '77777', 'password' => 'password'])->assertRedirect(route('pos.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_deactivated_mid_session_is_signed_out(): void
    {
        $user = $this->makeUser(Role::Cashier);
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get('/pos')->assertRedirect(route('login'));
    }

    public function test_cashier_only_sees_their_own_sales_receipt(): void
    {
        $a = $this->makeUser(Role::Cashier);
        $b = $this->makeUser(Role::Cashier);
        $product = $this->makeProduct();
        $cart = new \App\Domain\Cart\Cart();
        $cart->add($product->id);
        $sale = app(\App\Services\SaleService::class)->checkout($a, $cart);

        $this->actingAs($a)->get(route('sales.show', $sale))->assertOk();
        $this->actingAs($b)->get(route('sales.show', $sale))->assertForbidden();
    }
}
