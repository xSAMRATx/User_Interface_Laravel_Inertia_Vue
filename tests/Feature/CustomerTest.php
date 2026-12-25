<?php

use App\Models\Customer;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Workflow: guest is sent to login -> logged-in user lists customers
| (paginated) -> opens the create form -> creates a customer ->
| validation rejects duplicate/invalid data.
| Order pages are not built yet, so only their access guard is tested.
*/

test('guests cannot access customer or order pages', function () {
    $this->get('/customers')->assertRedirect('/login');
    $this->get('/customers/create')->assertRedirect('/login');
    $this->post('/customers', ['name' => 'Guest', 'email' => 'guest@example.com'])
        ->assertRedirect('/login');
    $this->get('/orders')->assertRedirect('/login');

    $this->assertDatabaseCount('customers', 0);
});

test('authenticated user can list customers with pagination', function () {
    $user = User::factory()->create();
    Customer::create(['name' => 'First Customer', 'email' => 'first@example.com', 'phone' => '01700000001']);
    Customer::create(['name' => 'Second Customer', 'email' => 'second@example.com']);

    $this->actingAs($user)->get('/customers')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Customers/Index')
            ->has('customers.data', 2)
            ->where('customers.total', 2));
});

test('authenticated user can open the create customer page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/customers/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Customers/Create'));
});

test('authenticated user can create a customer', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/customers', [
        'name' => 'New Customer',
        'email' => 'new@example.com',
        'phone' => '01700000002',
    ])->assertRedirect(route('customers.index'));

    $this->assertDatabaseHas('customers', [
        'name' => 'New Customer',
        'email' => 'new@example.com',
        'phone' => '01700000002',
    ]);
});

test('customer creation validates name and unique email', function () {
    $user = User::factory()->create();
    Customer::create(['name' => 'Existing', 'email' => 'taken@example.com']);

    $this->actingAs($user)->post('/customers', ['email' => 'not-an-email'])
        ->assertSessionHasErrors(['name', 'email']);

    $this->actingAs($user)->post('/customers', ['name' => 'Copy', 'email' => 'taken@example.com'])
        ->assertSessionHasErrors('email');

    $this->assertDatabaseCount('customers', 1);
});

test('authenticated user can visit the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dashboard'));
});
