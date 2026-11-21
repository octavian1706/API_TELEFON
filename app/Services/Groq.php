<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\UploadedFile;
use Exception;

class Groq
{
    protected string $apiKey;
    protected string $url;

    public function __construct()
    {
        $this->apiKey = config('services.groq.api_key', env('GROQ_API_KEY'));
        $this->url = 'https://api.groq.com/openai/v1/';
    }

    public function processAudio(string|UploadedFile $audioFile): array
    {
        $whisperResponse = $this->transcribeAudio($audioFile);

        $cleanSegments = collect($whisperResponse['segments'] ?? [])->map(fn($seg) => [
            'id'    => $seg['id'],
            'start' => $seg['start'],
            'end'   => $seg['end'],
            'text'  => $seg['text'],
        ])->all();

        if (empty($cleanSegments)) {
            throw new Exception('Whisper nu a returnat niciun segment valid.');
        }

        $result = $this->diarizeSegments(['segments' => $cleanSegments]);
        $result['segments'] = $this->forceConsistency($result['segments']);

        return $result;
    }

    private function transcribeAudio(string|UploadedFile $audioFile): array
    {
        $filePath = is_string($audioFile) ? $audioFile : $audioFile->getRealPath();
        $fileName = is_string($audioFile) ? basename($audioFile) : $audioFile->getClientOriginalName();

        $response = Http::withToken($this->apiKey)
            ->timeout(90)
            ->attach('file', file_get_contents($filePath), $fileName)
            ->post($this->url . 'audio/transcriptions', [
                'model' => 'whisper-large-v3-turbo',
                'response_format' => 'verbose_json',
                'timestamp_granularities[]' => 'segment',
                'language' => 'ro',
            ]);

        if ($response->failed()) {
            throw new Exception('Eroare la Whisper API: ' . $response->body());
        }

        return $response->json();
    }

    private function diarizeSegments(array $segmentsPayload): array
    {
        $models = [
            'openai/gpt-oss-120b',
            'qwen/qwen3.8-27b',
            'llama-3.3-70b-versatile',
        ];

        $systemPrompt = <<<'PROMPT'
Esti un expert in analiza conversatiilor telefonice de vanzari.
Identifica corect cine vorbeste in fiecare segment: Operator sau Client.

Operator = persoana care suna din partea companiei, prezinta produsul, face oferta.
Client = persoana care a primit apelul, raspunde, intreaba, refuza sau spune ca nu are timp.

Reguli:
- Citeste toata conversatia inainte sa etichetezi.
- Stabileste Operatorul dupa prima prezentare clara ("v-am sunat", "sunt de la", "va prezint").
- Pastreaza consecventa. Nu schimba rolurile la mijloc.
- Segmentele scurte ("Da.", "Alo?") se eticheteaza dupa context.
- Returneaza EXACT acelasi numar de segmente.
- Pastreaza exact id, start, end si textul original.
- Returneaza DOAR JSON valid.
PROMPT;

        $userPrompt = "Clasifica fiecare segment din conversatia urmatoare. Pastreaza datele exacte:\n\n"
            . json_encode($segmentsPayload, JSON_UNESCAPED_UNICODE);

        $schema = [
            'type' => 'object',
            'properties' => [
                'segments' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'integer'],
                            'start' => ['type' => 'number'],
                            'end' => ['type' => 'number'],
                            'speaker' => [
                                'type' => 'string',
                                'enum' => ['Operator', 'Client', 'Necunoscut'],
                            ],
                            'text' => ['type' => 'string'],
                        ],
                        'required' => ['id', 'start', 'end', 'speaker', 'text'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['segments'],
            'additionalProperties' => false,
        ];

        $lastError = null;

        foreach ($models as $model) {
            try {
                $response = Http::withToken($this->apiKey)
                    ->timeout(120)
                    ->post($this->url . 'chat/completions', [
                        'model' => $model,
                        'temperature' => 0,
                        'reasoning_effort' => 'medium',
                        'messages' => [
                            ['role' => 'system', 'content' => $systemPrompt],
                            ['role' => 'user', 'content' => $userPrompt],
                        ],
                        'response_format' => [
                            'type' => 'json_schema',
                            'json_schema' => [
                                'name' => 'call_transcription',
                                'strict' => true,
                                'schema' => $schema,
                            ],
                        ],
                    ]);

                if ($response->successful()) {
                    $content = $response->json('choices.0.message.content');
                    $decoded = json_decode($content, true);

                    if (!empty($decoded['segments']) && count($decoded['segments']) === count($segmentsPayload['segments'])) {
                        return $decoded;
                    }
                }

                $lastError = $response->body();
            } catch (Exception $e) {
                $lastError = $e->getMessage();
            }
        }

        throw new Exception('Eroare la Diarizare API (toate modelele au esuat): ' . $lastError);
    }

    private function forceConsistency(array $segments): array
    {
        $operatorKeywords = [
            'v-am sunat', 'v-am contactat', 'sunt de la', 'va prezint',
            'produsul', 'oferta', 'va contactez', 'va propun', 'reprezentant'
        ];

        $firstOperatorIndex = null;

        foreach ($segments as $i => &$seg) {
            $text = mb_strtolower($seg['text'] ?? '');

            foreach ($operatorKeywords as $kw) {
                if (str_contains($text, $kw)) {
                    $seg['speaker'] = 'Operator';
                    if ($firstOperatorIndex === null) {
                        $firstOperatorIndex = $i;
                    }
                    break;
                }
            }
        }
        unset($seg);

        if ($firstOperatorIndex !== null) {
            $current = 'Operator';
            for ($i = 0; $i < count($segments); $i++) {
                if ($i < $firstOperatorIndex) {
                    if (empty($segments[$i]['speaker']) || $segments[$i]['speaker'] === 'Necunoscut') {
                        $segments[$i]['speaker'] = 'Client';
                    }
                } else {
                    if (empty($segments[$i]['speaker']) || $segments[$i]['speaker'] === 'Necunoscut') {
                        $segments[$i]['speaker'] = $current;
                    }
                    $current = $current === 'Operator' ? 'Client' : 'Operator';
                }
            }
        }

        return $segments;
    }
}