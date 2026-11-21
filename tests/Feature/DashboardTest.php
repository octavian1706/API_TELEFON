<?php

use App\Models\Recording;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('the dashboard shows recording totals and the latest calls', function () {
    $user = User::factory()->create();

    foreach (['uploaded', 'transcribed', 'failed'] as $status) {
        Recording::query()->create([
            'file_name' => "call-{$status}.wav",
            'file_size' => 100,
            'file_path' => "recordings/call-{$status}.wav",
            'phone_number' => '070000000'.$status[0],
            'mime_type' => 'audio/wav',
            'status' => $status,
            'transcris' => $status === 'transcribed',
            'synced' => false,
        ]);
    }

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('stats.total', 3)
            ->where('stats.transcribed', 1)
            ->where('stats.pending', 1)
            ->where('stats.failed', 1)
            ->where('stats.today', 3)
            ->has('recent', 3)
            ->where('recent.0.status', 'failed'));
});
