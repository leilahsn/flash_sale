<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;


    public function test_user_can_successfully_create_order_from_valid_reservation()
    {
        $user = User::factory()->create();

        $product = Product::factory()->create([
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($user, 'sanctum');

        $reserveResponse = $this->postJson(
            "/api/products/{$product->id}/reserve"
        );

        $reserveResponse->assertOk();

        $reservation = Reservation::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->latest('id')
            ->firstOrFail();

        $orderResponse = $this->postJson('/api/orders', [
            'reservation_id' => $reservation->id,
        ]);

        $orderResponse->assertOk();

        $this->assertDatabaseHas('orders', [
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'product_id' => $product->id,
            'status' => 'confirmed',
        ]);

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => Reservation::STATUS_CONVERTED,
        ]);

        $this->assertSame(
            1,
            Order::query()
                ->where('reservation_id', $reservation->id)
                ->count()
        );
    }


    public function test_user_cannot_create_order_from_expired_reservation()
    {
        $user = User::factory()->create();

        $product = Product::factory()->create([
            'stock' => 5,
            'is_active' => true,
        ]);

        $reservation = Reservation::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'unit_price' => $product->price,
            'expires_at' => now()->subMinute(),
            'status' => Reservation::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $response = $this->postJson('/api/orders', [
            'reservation_id' => $reservation->id,
        ]);

        $response->assertStatus(409);

        $this->assertDatabaseMissing('orders', [
            'reservation_id' => $reservation->id,
        ]);

        // The expiration command is responsible for changing this status.
        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => Reservation::STATUS_ACTIVE,
        ]);
    }


    public function test_user_cannot_create_two_orders_from_same_reservation()
    {
        $user = User::factory()->create();

        $product = Product::factory()->create([
            'stock' => 5,
            'is_active' => true,
        ]);

        $reservation = Reservation::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'unit_price' => $product->price,
            'expires_at' => now()->addMinutes(5),
            'status' => Reservation::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        // First order should succeed.
        $firstResponse = $this->postJson('/api/orders', [
            'reservation_id' => $reservation->id,
        ]);

        $firstResponse->assertOk();

        // Second order using the same reservation should fail.
        $secondResponse = $this->postJson('/api/orders', [
            'reservation_id' => $reservation->id,
        ]);

        $secondResponse->assertStatus(409);

        // Only one order must exist.
        $this->assertSame(
            1,
            Order::query()
                ->where('reservation_id', $reservation->id)
                ->count()
        );
    }


    public function test_user_cannot_create_order_from_another_users_reservation()
    {
        $reservationOwner = User::factory()->create();
        $anotherUser = User::factory()->create();

        $product = Product::factory()->create([
            'stock' => 5,
            'is_active' => true,
        ]);

        $reservation = Reservation::create([
            'product_id' => $product->id,
            'user_id' => $reservationOwner->id,
            'unit_price' => $product->price,
            'expires_at' => now()->addMinutes(5),
            'status' => Reservation::STATUS_ACTIVE,
        ]);

        $this->actingAs($anotherUser, 'sanctum');

        $response = $this->postJson('/api/orders', [
            'reservation_id' => $reservation->id,
        ]);

        // The reservation is not found for this user.
        $response->assertNotFound();

        $this->assertDatabaseMissing('orders', [
            'reservation_id' => $reservation->id,
        ]);

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => Reservation::STATUS_ACTIVE,
        ]);
    }


    public function test_only_one_user_can_reserve_last_available_stock()
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $product = Product::factory()->create([
            'stock' => 1,
            'is_active' => true,
        ]);

        // First user reserves the only available unit.
        $this->actingAs($firstUser, 'sanctum');

        $firstResponse = $this->postJson(
            "/api/products/{$product->id}/reserve"
        );

        $firstResponse->assertOk();

        // Second user tries to reserve the same product.
        $this->actingAs($secondUser, 'sanctum');

        $secondResponse = $this->postJson(
            "/api/products/{$product->id}/reserve"
        );

        $secondResponse->assertStatus(409);

        // Only one reservation should exist.
        $this->assertSame(
            1,
            Reservation::query()
                ->where('product_id', $product->id)
                ->where('status', Reservation::STATUS_ACTIVE)
                ->count()
        );
    }


    public function test_user_cannot_reserve_inactive_product()
    {
        $user = User::factory()->create();

        $product = Product::factory()->create([
            'stock' => 5,
            'is_active' => false,
        ]);

        $this->actingAs($user, 'sanctum');

        $response = $this->postJson(
            "/api/products/{$product->id}/reserve"
        );

        $response->assertStatus(409);

        $this->assertDatabaseMissing('reservations', [
            'product_id' => $product->id,
            'user_id' => $user->id,
        ]);
    }


    public function test_user_cannot_reserve_product_with_no_available_stock()
    {
        $user = User::factory()->create();

        $product = Product::factory()->create([
            'stock' => 1,
            'is_active' => true,
        ]);

        // Occupy the only available unit.
        Reservation::create([
            'product_id' => $product->id,
            'user_id' => User::factory()->create()->id,
            'unit_price' => $product->price,
            'expires_at' => now()->addMinutes(5),
            'status' => Reservation::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $response = $this->postJson(
            "/api/products/{$product->id}/reserve"
        );

        $response->assertStatus(409);

        $this->assertDatabaseMissing('reservations', [
            'product_id' => $product->id,
            'user_id' => $user->id,
        ]);
    }
}
