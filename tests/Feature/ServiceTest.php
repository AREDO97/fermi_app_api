<?php

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('anyone can list active services', function () {
    $activeService = Service::factory()->create([
        'name'      => 'CCTV Surveillance',
        'is_active' => true,
    ]);

    Service::factory()->create([
        'name'      => 'Inactive Service',
        'is_active' => false,
    ]);

    $response = $this->getJson('/api/v1/services');

    $response->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonFragment([
            'id'        => $activeService->id,
            'name'      => 'CCTV Surveillance',
            'is_active' => true,
        ]);
});

test('admins and super admins can create a service', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/services', [
        'name'        => 'CCTV',
        'description' => 'Camera installation',
    ]);

    $response->assertStatus(201)
        ->assertJson([
            'message' => 'Service created successifully',
        ]);

    $this->assertDatabaseHas('services', [
        'name'        => 'CCTV',
        'description' => 'Camera installation',
    ]);
})->with(['admin', 'super_admin']);

test('non-admin users cannot create a service', function () {
    $user = User::factory()->create(['role' => 'user']);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/services', [
        'name'        => 'Electric Fence',
        'description' => 'Perimeter security',
    ]);

    $response->assertStatus(403);
});

test('admins can update a service', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Sanctum::actingAs($admin);

    $service = Service::factory()->create([
        'name'        => 'CCtv',
        'description' => 'camera installation',
    ]);

    $response = $this->patchJson("/api/v1/services/{$service->id}", [
        'name' => 'CCTV',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'message' => 'Service updated successifully',
        ]);

    $this->assertDatabaseHas('services', [
        'id'          => $service->id,
        'name'        => 'CCTV',
        'description' => 'camera installation',
    ]);
});

test('non-admin users cannot update a service', function () {
    $user = User::factory()->create(['role' => 'user']);
    Sanctum::actingAs($user);

    $service = Service::factory()->create(['name' => 'Intercoms']);

    $response = $this->patchJson("/api/v1/services/{$service->id}", [
        'name' => 'Updated Intercoms',
    ]);

    $response->assertStatus(403);
});

test('admins can mark a service as inactive on delete', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Sanctum::actingAs($admin);

    $service = Service::factory()->create([
        'name'      => 'Air Conditioning',
        'is_active' => true,
    ]);

    $response = $this->deleteJson("/api/v1/services/{$service->id}");

    $response->assertStatus(200)
        ->assertJson([
            'message' => 'Service deleted successifully',
        ]);

    $this->assertDatabaseHas('services', [
        'id'        => $service->id,
        'is_active' => false,
    ]);
});

test('guests cannot access protected service endpoints', function () {
    $service = Service::factory()->create();

    $this->postJson('/api/v1/services', ['name' => 'Test'])->assertStatus(401);
    $this->patchJson("/api/v1/services/{$service->id}", ['name' => 'Test'])->assertStatus(401);
    $this->deleteJson("/api/v1/services/{$service->id}")->assertStatus(401);
});