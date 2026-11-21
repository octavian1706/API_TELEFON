<?php

namespace App\Jobs;

use App\Events\RecordingChanged;
use App\Models\Recording;
use App\Services\AssemblyAI;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class TranscribeRecording implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 400;

    public int $tries = 2;

    public function __construct(public Recording $recording) {}

    /**
     * @return array<int, WithoutOverlapping>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('recording-'.$this->recording->id))
                ->dontRelease()
                ->expireAfter(420),
        ];
    }

    public function handle(AssemblyAI $assemblyAI): void
    {
        $audioPath = Storage::disk('local')->path($this->recording->file_path);

        try {
            $result = $assemblyAI->processAudio($audioPath);

            $fullText = $result['text'] ?? collect($result['segments'] ?? [])->pluck('text')->implode(' ');

            $this->recording->update([
                'text' => trim($fullText),
                'segments' => json_encode($result['segments'], JSON_UNESCAPED_UNICODE),
                'transcris' => true,
                'status' => 'transcribed',
            ]);
        } catch (\Exception $e) {
            $this->recording->update([
                'status' => 'failed',
                'transcribe_error' => $e->getMessage(),
            ]);
        }

        $this->broadcastChange();
    }

    private function broadcastChange(): void
    {
        rescue(fn () => RecordingChanged::dispatch($this->recording->id));
    }
}
