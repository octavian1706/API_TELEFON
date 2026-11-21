<?php

namespace App\Http\Controllers;

use App\Events\RecordingChanged;
use App\Models\Recording;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard', [
            'stats' => Inertia::live(
                fn (): array => $this->stats(),
                on: RecordingChanged::class,
                throttle: 200,
            ),
            'recent' => Inertia::live(
                fn (): array => $this->recent(),
                on: RecordingChanged::class,
                throttle: 200,
            ),
        ]);
    }

    /**
     * @return array{total: int, transcribed: int, pending: int, failed: int, today: int}
     */
    private function stats(): array
    {
        return [
            'total' => Recording::query()->count(),
            'transcribed' => Recording::query()->where('status', 'transcribed')->count(),
            'pending' => Recording::query()->where('status', 'uploaded')->count(),
            'failed' => Recording::query()->where('status', 'failed')->count(),
            'today' => Recording::query()->whereDate('created_at', today())->count(),
        ];
    }

    /**
     * @return array<int, array{id: int, phone_number: string|null, file_name: string, status: string, created_at: string}>
     */
    private function recent(): array
    {
        return Recording::query()
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (Recording $recording): array => [
                'id' => $recording->id,
                'phone_number' => $recording->phone_number,
                'file_name' => $recording->file_name,
                'status' => $recording->status,
                'created_at' => $recording->created_at?->format('d.m.Y H:i') ?? '',
            ])
            ->all();
    }
}
