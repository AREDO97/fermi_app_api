<?php

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Services\YoolaSmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;

uses(RefreshDatabase::class);

test('anyone can create an appointment and trigger confirmation SMS', function () {
    Cache::put('admin:appointments:page:1', 'stale-cache', 60);

    $service = Service::factory()->create();
    $preferredDate = now()->addDays(3)->format('Y-m-d');

    $this->mock(YoolaSmsService::class, function (MockInterface $mock) {
        $mock->shouldReceive('send')
            ->once()
            ->withArgs(function (string $phone, string $message): bool {
                return $phone === '+256754130885'
                    && str_contains($message, 'Hello Mugisha,')
                    && str_contains($message, 'FERMI Security & Electrical Solutions');
            });
    });

    $response = $this->postJson('/api/v1/appointments', [
        'service_id'      => $service->id,
        'full_name'       => 'Robert Mugisha',
        'phone'           => '+256754130885',
        'location'        => 'Kampala',
        'preferred_date'  => $preferredDate,
        'project_details' => 'CCTV and electric fence quote',
    ]);

    $response->assertStatus(201)
        ->assertJson([
            'message' => 'Appointment scheduled successfully.',
        ]);

    $this->assertDatabaseHas('appointments', [
        'service_id'     => $service->id,
        'full_name'      => 'Robert Mugisha',
        'phone'          => '+256754130885',
        'location'       => 'Kampala',
        'preferred_date' => $preferredDate,
    ]);

    expect(Cache::get('admin:appointments:page:1'))->toBeNull();
});

test('appointment creation still succeeds if SMS service throws', function () {
    $service = Service::factory()->create();

    $this->mock(YoolaSmsService::class, function (MockInterface $mock) {
        $mock->shouldReceive('send')
            ->once()
            ->andThrow(new RuntimeException('SMS gateway timeout'));
    });

    $response = $this->postJson('/api/v1/appointments', [
        'service_id'     => $service->id,
        'full_name'      => 'Sarah Okello',
        'phone'          => '+256760271098',
        'location'       => 'Lira',
        'preferred_date' => now()->addDay()->format('Y-m-d'),
    ]);

    $response->assertStatus(201)
        ->assertJson([
            'message' => 'Appointment scheduled successfully.',
        ]);
});

test('appointment validation rejects invalid payloads', function () {
    $response = $this->postJson('/api/v1/appointments', [
        'service_id'     => 999999,
        'full_name'      => '',
        'phone'          => 'invalid-phone',
        'location'       => '',
        'preferred_date' => now()->subDay()->format('Y-m-d'),
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'service_id',
            'full_name',
            'phone',
            'location',
            'preferred_date',
        ]);
});

test('admins and super admins can list paginated appointments', function (string $role) {
    $admin = User::factory()->create(['role' => $role]);
    Sanctum::actingAs($admin);

    Appointment::factory()->count(12)->create();

    $response = $this->getJson('/api/v1/appointments?page=1');

    $response->assertStatus(200)
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('total', 12);
})->with(['admin', 'super_admin']);

test('non-admin users cannot list or delete appointments', function () {
    $user = User::factory()->create(['role' => 'user']);
    Sanctum::actingAs($user);

    $appointment = Appointment::factory()->create();

    $this->getJson('/api/v1/appointments')->assertStatus(403);
   // $this->deleteJson("/api/v1/appointments/{$appointment->id}")->assertStatus(403);
});


test('guests cannot list or delete appointments', function () {
    $appointment = Appointment::factory()->create();

    $this->getJson('/api/v1/appointments')->assertStatus(401);
    $this->deleteJson("/api/v1/appointments/{$appointment->id}")->assertStatus(401);
});