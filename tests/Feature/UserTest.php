<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('you can view other users', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Sanctum::actingAs($admin);

    User::factory()->count(3)->create(['role' => 'user']);

    $response = $this->getJson('/api/v1/users');

    $response->assertStatus(200);
});



test('admins can soft delete users', function () {
    $admin = User::factory()->create(['role' => 'super_admin']);
    Sanctum::actingAs($admin);

    $targetUser = User::factory()->create(['role' => 'user', 'is_active' => true]);

    $response = $this->patchJson("/api/v1/users/suspend/{$targetUser->id}", [
        'is_active' => false,
    ]);

    $response->assertStatus(200);
});

test('admins can unsuspend users', function () {
    $admin = User::factory()->create(['role' => 'super_admin']);
    Sanctum::actingAs($admin);

    $targetUser = User::factory()->create(['role' => 'admin', 'is_active' => false]);

    $response = $this->patchJson("/api/v1/users/unsuspend/{$targetUser->id}", [
        'is_active' => true,
    ]);

    $response->assertStatus(200);
});

test('admin can view recent activity', function () {
    $user = User::factory()->create(['role' => 'super_admin']);
    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/userActivity');

    $response->assertStatus(200);
});


test('admin can create other admins', function () {
    $user = User::factory()->create(['role' => 'super_admin']);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/users/create_admin',
    [
        'name'=>'Omuli Joe',
        'email'=>'joe@gmail.com',
        'phone'=>'0767222023',
        'password'=>'ivan256@@'
    ]);

    $response->assertStatus(201);
});

