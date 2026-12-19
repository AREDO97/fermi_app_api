<?php

use App\Mail\InquiryReply;
use App\Models\Inquiry;
use App\Models\User;
use App\Services\YoolaSmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('anyone can submit an inquiry and clear page 1 cache', function () {
    Cache::put('admin:inquiries:page:1', 'cached', now()->addMinutes(5));

    $response = $this->postJson('/api/v1/inquiry', [
        'full_name' => 'Aredo Ivan',
        'email'     => 'ivan@example.com',
        'phone'     => '+256700000000',
        'subject'   => 'Support',
        'message'   => 'Need help with API.',
    ]);

    $response->assertStatus(201);
    expect(Cache::get('admin:inquiries:page:1'))->toBeNull();
});

test('admin can view inquiries', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Sanctum::actingAs($admin);

    Inquiry::create([
        'full_name' => 'Okello Grace',
        'email'     => 'grace@example.com',
        'phone'     => '+256771234567',
        'subject'   => 'General',
        'message'   => 'Hello',
    ]);

    $response = $this->getJson('/api/v1/inquiry');

    $response->assertStatus(200);
});

test('super admin can view inquiries', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);
    Sanctum::actingAs($superAdmin);

    $response = $this->getJson('/api/v1/inquiry');

    $response->assertStatus(200);
});

test('non admin cannot view inquiries', function () {
    $user = User::factory()->create(['role' => 'user']);
    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/inquiry');

    $response->assertStatus(403);
});


test('reply still returns 200 and logs if sms fails', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Sanctum::actingAs($admin);
    Mail::fake();
    Log::spy();

    $inquiry = Inquiry::create([
        'full_name' => 'SingleName',
        'email'     => 'single@example.com',
        'phone'     => '+256700000001',
        'subject'   => 'SMS check',
        'message'   => 'Test',
    ]);

    $smsMock = Mockery::mock(YoolaSmsService::class);
    $smsMock->shouldReceive('send')
        ->once()
        ->andThrow(new RuntimeException('SMS failed'));
    $this->app->instance(YoolaSmsService::class, $smsMock);

    $response = $this->patchJson("/api/v1/inquiry/{$inquiry->id}", [
        'reply' => 'Fallback email check.',
    ]);

    $response->assertStatus(200);
    Log::shouldHaveReceived('error')->once();
});

test('non admin cannot reply to an inquiry', function () {
    $user = User::factory()->create(['role' => 'user']);
    Sanctum::actingAs($user);

    $inquiry = Inquiry::create([
        'full_name' => 'Aredo Ivan',
        'email'     => 'ivan@example.com',
        'phone'     => '+256700000000',
        'subject'   => 'Guard test',
        'message'   => 'Test',
    ]);

    $response = $this->patchJson("/api/v1/inquiry/{$inquiry->id}", [
        'reply' => 'Blocked reply',
    ]);

    $response->assertStatus(403);
});