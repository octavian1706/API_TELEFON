<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Exception;

class AssemblyAI
{
    protected string $apiKey;
    protected string $baseUrl = 'https://api.assemblyai.com';

    public function __construct()
    {
        $this->apiKey = config('services.assembly.api_key', env('ASSEMBLY_API_KEY'));
    }

    public function processAudio(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("Fișierul audio nu există: {$filePath}");
        }

        $uploadUrl = $this->uploadFile($filePath);

        $transcriptId = $this->startTranscription($uploadUrl);

        $transcript = $this->waitForTranscript($transcriptId);

        return $this->formatResult($transcript);
    }

    private function uploadFile(string $filePath): string
    {
        $fileContents = file_get_contents($filePath);

        if ($fileContents === false) {
            throw new Exception("Nu pot citi fișierul: {$filePath}");
        }

        $response = Http::withHeaders([
            'authorization' => $this->apiKey,
        ])
            ->timeout(180)
            ->withBody($fileContents, 'application/octet-stream')
            ->post($this->baseUrl . '/v2/upload');

        if ($response->failed()) {
            throw new Exception('Eroare la upload AssemblyAI: ' . $response->body());
        }

        return $response->json('upload_url');
    }

    private function startTranscription(string $audioUrl): string
    {
        $response = Http::withHeaders([
            'authorization' => $this->apiKey,
            'content-type' => 'application/json',
        ])
            ->timeout(30)
            ->post($this->baseUrl . '/v2/transcript', [
                'audio_url' => $audioUrl,
                'speaker_labels' => true,
                'language_code' => 'ro', // schimba în 'auto' pentru detectare automată
                'speech_understanding' => [
                    'request' => [
                        'speaker_identification' => [
                            'speaker_type' => 'role',
                            'known_values' => ['Operator', 'Client'],
                        ],
                    ],
                ],
            ]);

        if ($response->failed()) {
            throw new Exception('Eroare la start transcription: ' . $response->body());
        }

        return $response->json('id');
    }

    private function waitForTranscript(string $transcriptId): array
    {
        $maxAttempts = 60; // ~3 minute max
        $attempt = 0;

        while ($attempt < $maxAttempts) {
            $response = Http::withHeaders([
                'authorization' => $this->apiKey,
            ])->get($this->baseUrl . "/v2/transcript/{$transcriptId}");

            if ($response->failed()) {
                throw new Exception('Eroare la polling transcript: ' . $response->body());
            }

            $data = $response->json();

            if ($data['status'] === 'completed') {
                return $data;
            }

            if ($data['status'] === 'error') {
                throw new Exception('Transcriere eșuată: ' . ($data['error'] ?? 'necunoscut'));
            }

            sleep(3);
            $attempt++;
        }

        throw new Exception('Timeout la așteptarea transcrierii AssemblyAI.');
    }

    private function formatResult(array $transcript): array
    {
        $segments = [];

        // Preferă utterances (mai precise cu diarizare)
        $utterances = $transcript['utterances'] ?? [];

        if (!empty($utterances)) {
            foreach ($utterances as $index => $utterance) {
                $segments[] = [
                    'id' => $index,
                    'start' => round(($utterance['start'] ?? 0) / 1000, 2), // ms → secunde
                    'end' => round(($utterance['end'] ?? 0) / 1000, 2),
                    'speaker' => $utterance['speaker'] ?? 'Necunoscut',
                    'text' => trim($utterance['text'] ?? ''),
                ];
            }
        } else {
            // Fallback pe words dacă nu există utterances
            $words = $transcript['words'] ?? [];
            $current = null;

            foreach ($words as $word) {
                $speaker = $word['speaker'] ?? 'Necunoscut';
                $text = $word['text'] ?? '';

                if (!$current || $current['speaker'] !== $speaker) {
                    if ($current) {
                        $segments[] = $current;
                    }
                    $current = [
                        'id' => count($segments),
                        'start' => round(($word['start'] ?? 0) / 1000, 2),
                        'end' => round(($word['end'] ?? 0) / 1000, 2),
                        'speaker' => $speaker,
                        'text' => $text,
                    ];
                } else {
                    $current['end'] = round(($word['end'] ?? 0) / 1000, 2);
                    $current['text'] .= ' ' . $text;
                }
            }

            if ($current) {
                $segments[] = $current;
            }
        }

        return [
            'segments' => $segments,
            'text' => $transcript['text'] ?? '',
        ];
    }
}
