<?php

use App\Enums\UserRole;
use App\Events\SpeedtestWaiting;
use App\Livewire\Topbar\Actions;
use App\Models\Result;
use App\Models\User;
use Illuminate\Bus\PendingBatch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Livewire\Livewire;

it('hides the speedtest action from users without the admin role', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::User]));

    Livewire::test(Actions::class)
        ->assertActionHidden('speedtest');
});

it('lets an admin start a speedtest against a selected server', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->actingAs($admin);

    Http::preventStrayRequests();
    Http::fake([
        'www.speedtest.net/api/js/servers*' => Http::response([
            ['id' => 12345, 'sponsor' => 'Example ISP', 'name' => 'Example City'],
        ]),
    ]);
    Bus::fake();
    Event::fake([SpeedtestWaiting::class]);

    Livewire::test(Actions::class)
        ->callAction('speedtest', data: ['server_id' => 12345])
        ->assertHasNoActionErrors()
        ->assertNotified();

    $result = Result::sole();

    expect($result->dispatched_by)->toBe($admin->id)
        ->and($result->server_id)->toBe(12345);

    Bus::assertBatched(fn (PendingBatch $batch): bool => $batch->name === 'Ookla Speedtest');
});

it('does not accept the error placeholder as a server when Ookla servers cannot be fetched', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

    Http::preventStrayRequests();
    Http::fake([
        'www.speedtest.net/api/js/servers*' => Http::response(status: 500),
    ]);
    Sleep::fake();
    Bus::fake();

    Livewire::test(Actions::class)
        ->callAction('speedtest', data: ['server_id' => 'error'])
        ->assertHasActionErrors(['server_id' => 'in']);

    expect(Result::count())->toBe(0);

    Bus::assertNothingBatched();
});
