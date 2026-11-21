<?php

use App\Events\RecordingChanged;
use App\Jobs\TranscribeRecording;
use App\Models\Recording;
use App\Models\User;
use App\Services\AssemblyAI;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

test('uploading a recording broadcasts a small live signal and queues transcription', function () {
    Queue::fake();
    Event::fake([RecordingChanged::class]);

    $user = User::factory()->create();
    $token = $user->createToken('phone')->plainTextToken;

    $response = $this->withToken($token)->post('/api/recordings/upload', [
        'audio' => UploadedFile::fake()->create(
            '20261113_120000.124+0200_IN_0790460533.wav',
            20,
            'audio/wav',
        ),
    ]);

    $response->assertOk();

    $recording = Recording::query()->first();

    expect($recording)->not->toBeNull()
        ->and($recording->phone_number)->toBe('0790460533')
        ->and($recording->status)->toBe('uploaded');

    Event::assertDispatched(
        RecordingChanged::class,
        function (RecordingChanged $event) use ($recording) {
            return $event->recordingId === $recording->id
                && $event->broadcastWith() === ['id' => $recording->id]
                && $event->broadcastOn()->name === 'recordings';
        },
    );

    Queue::assertPushed(TranscribeRecording::class, function (TranscribeRecording $job) use ($recording) {
        return $job->recording->is($recording) && $job->connection === 'database';
    });
});

test('a finished transcription broadcasts the same live signal', function () {
    Storage::fake('local');
    Event::fake([RecordingChanged::class]);

    $recording = Recording::query()->create([
        'file_name' => 'call.wav',
        'file_size' => 10,
        'file_path' => 'recordings/call.wav',
        'phone_number' => '0700000000',
        'mime_type' => 'audio/wav',
        'status' => 'uploaded',
        'transcris' => false,
        'synced' => false,
    ]);

    Storage::disk('local')->put($recording->file_path, 'audio');

    $assembly = Mockery::mock(AssemblyAI::class);
    $assembly->shouldReceive('processAudio')->once()->andReturn([
        'text' => 'buna ziua',
        'segments' => [
            ['id' => 0, 'speaker' => 'Operator', 'text' => 'buna ziua', 'start' => 0, 'end' => 1],
        ],
    ]);

    (new TranscribeRecording($recording))->handle($assembly);

    $recording->refresh();

    expect($recording->transcris)->toBeTrue()
        ->and($recording->status)->toBe('transcribed')
        ->and($recording->text)->toBe('buna ziua');

    Event::assertDispatched(RecordingChanged::class, function (RecordingChanged $event) use ($recording) {
        return $event->recordingId === $recording->id
            && strlen((string) json_encode($event->broadcastWith())) < 100;
    });
});

test('a failed transcription still broadcasts so the list can refresh', function () {
    Storage::fake('local');
    Event::fake([RecordingChanged::class]);

    $recording = Recording::query()->create([
        'file_name' => 'call.wav',
        'file_size' => 10,
        'file_path' => 'recordings/call.wav',
        'phone_number' => '0700000000',
        'mime_type' => 'audio/wav',
        'status' => 'uploaded',
        'transcris' => false,
        'synced' => false,
    ]);

    $assembly = Mockery::mock(AssemblyAI::class);
    $assembly->shouldReceive('processAudio')->once()->andThrow(new RuntimeException('assembly down'));

    (new TranscribeRecording($recording))->handle($assembly);

    $recording->refresh();

    expect($recording->status)->toBe('failed')
        ->and($recording->transcribe_error)->toBe('assembly down');

    Event::assertDispatched(RecordingChanged::class);
});

test('the recordings page listens for recording changes', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('recordings.index'));

    $response->assertOk();

    preg_match('/<script[^>]*type="application\/json"[^>]*>(.*?)<\/script>/s', $response->getContent(), $matches);

    $page = json_decode(html_entity_decode($matches[1] ?? ''), true);

    expect($page['component'])->toBe('Recordings/Index')
        ->and($page['liveProps']['recordings']['listeners'][0]['channel']['name'])->toBe('recordings')
        ->and($page['liveProps']['recordings']['listeners'][0]['events'])->toContain(RecordingChanged::class)
        ->and($page['liveProps']['stats']['listeners'][0]['events'])->toContain(RecordingChanged::class);
});
