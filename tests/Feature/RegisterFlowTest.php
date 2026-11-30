<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesPosData;
use Tests\TestCase;

class RegisterFlowTest extends TestCase
{
    use MakesPosData, RefreshDatabase;

    public function test_scanning_a_valid_sku_adds_the_item(): void
    {
        $product = $this->makeProduct(stock: 3, extra: ['sku' => '4011']);

        $this->actingAs($this->makeUser())->post(route('pos.cart.scan'), ['code' => ' 4011 ']);

        $this->assertSame([$product->id => 1], session('cart')['lines']);
    }

    public function test_scanning_an_unknown_code_adds_nothing(): void
    {
        $this->makeProduct(extra: ['sku' => '4011']);

        $this->actingAs($this->makeUser())->post(route('pos.cart.scan'), ['code' => '999999']);

        $this->assertEmpty(session('cart')['lines'] ?? []);
    }

    public function test_scanning_an_out_of_stock_item_is_refused(): void
    {
        $this->makeProduct(stock: 0, extra: ['sku' => '5555']);

        $this->actingAs($this->makeUser())->post(route('pos.cart.scan'), ['code' => '5555']);

        $this->assertEmpty(session('cart')['lines'] ?? []);
    }

    public function test_adding_an_item_puts_it_in_the_session_cart(): void
    {
        $product = $this->makeProduct(stock: 3);

        $this->actingAs($this->makeUser())->post(route('pos.cart.add', $product->id))->assertRedirect(route('pos.index'));

        $this->assertSame([$product->id => 1], session('cart')['lines']);
    }

    public function test_out_of_stock_items_cannot_be_added(): void
    {
        $product = $this->makeProduct(stock: 0);

        $this->actingAs($this->makeUser())->post(route('pos.cart.add', $product->id));

        $this->assertEmpty(session('cart')['lines'] ?? []);
    }

    public function test_cannot_add_more_units_than_are_in_stock(): void
    {
        $product = $this->makeProduct(stock: 2);
        $user = $this->actingAs($this->makeUser());

        foreach (range(1, 4) as $i) {
            $user->post(route('pos.cart.add', $product->id));
        }

        $this->assertSame(2, session('cart')['lines'][$product->id]);
    }

    public function test_full_sale_through_the_http_buttons(): void
    {
        $product = $this->makeProduct(stock: 5, price: 50.0);
        $user = $this->actingAs($this->makeUser());

        $user->post(route('pos.cart.add', $product->id));
        $response = $user->post(route('pos.checkout'));

        $response->assertRedirect();
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertEmpty(session('cart')['lines']);
    }

    public function test_invalid_discount_is_rejected(): void
    {
        $product = $this->makeProduct();
        $user = $this->actingAs($this->makeUser());
        $user->post(route('pos.cart.add', $product->id));

        $user->post(route('pos.cart.discount'), ['type' => 'percent', 'value' => 90]);

        $this->assertNull(session('cart')['discount']);
    }

    public function test_operator_can_be_changed_when_no_sale_is_in_progress(): void
    {
        $first = $this->makeUser(Role::Cashier, ['employee_id' => '11111']);
        $second = $this->makeUser(Role::Cashier, ['employee_id' => '22222']);

        $this->actingAs($first)
            ->post(route('pos.operator'), ['login' => '22222', 'password' => 'password'])
            ->assertRedirect(route('pos.index'));

        $this->assertAuthenticatedAs($second);
        $this->assertDatabaseHas('audit_logs', ['action' => 'operator.changed']);
    }

    public function test_operator_cannot_be_changed_mid_sale(): void
    {
        $first = $this->makeUser(Role::Cashier);
        $second = $this->makeUser(Role::Cashier, ['employee_id' => '33333']);
        $product = $this->makeProduct();

        $client = $this->actingAs($first);
        $client->post(route('pos.cart.add', $product->id));
        $client->post(route('pos.operator'), ['login' => '33333', 'password' => 'password']);

        $this->assertAuthenticatedAs($first);
    }

    public function test_wrong_operator_password_keeps_the_current_operator(): void
    {
        $first = $this->makeUser(Role::Cashier);
        $this->makeUser(Role::Cashier, ['employee_id' => '44444']);

        $this->actingAs($first)->post(route('pos.operator'), ['login' => '44444', 'password' => 'wrong']);

        $this->assertAuthenticatedAs($first);
    }
}
