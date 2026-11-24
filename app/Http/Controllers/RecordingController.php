<?php

namespace App\Http\Controllers;

use App\Events\RecordingChanged;
use App\Jobs\TranscribeRecording;
use App\Models\Recording;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecordingController extends Controller
{
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'audio' => 'required|file|mimes:wav,mp3,m4a,ogg|max:51200',
        ]);

        $file = $request->file('audio');
        $originalName = $file->getClientOriginalName();
        $size = $file->getSize();
        $mime = $file->getMimeType();

        $path = $file->store('recordings', 'local');

        $phoneNumberFromName = explode('.', explode('_', $originalName)[3])[0];

        $recording = Recording::create([
            'file_name' => $originalName,
            'file_size' => $size,
            'file_path' => $path,
            'phone_number' => $phoneNumberFromName ?? null,
            'mime_type' => $mime,
            'status' => 'uploaded',
            'transcris' => false,
            'synced' => false,
        ]);

        rescue(fn () => RecordingChanged::dispatch($recording->id));

        TranscribeRecording::dispatch($recording)->onConnection('database');

        return response()->json([
            'status' => 'ok',
            'message' => 'File stored',
            'id' => $recording->id,
            'path' => $path,
        ]);
    }

    public function index(Request $request): Response
    {
        $page = (int) $request->input('page', 1);

        return Inertia::render('Recordings/Index', [
            'recordings' => Inertia::live(
                fn () => Recording::latest()->paginate(15, ['*'], 'page', $page)->through(fn (Recording $rec) => [
                    'id' => $rec->id,
                    'file_name' => $rec->file_name,
                    'file_size' => $rec->file_size,
                    'phone_number' => $rec->phone_number,
                    'status' => $rec->status,
                    'transcris' => $rec->transcris,
                    'transcribe_error' => $rec->transcribe_error,
                    'segments' => $rec->segments,
                    'synced' => $rec->synced,
                    'text' => $rec->text,
                    'created_at' => $rec->created_at->format('d.m.Y H:i'),
                ]),
                on: RecordingChanged::class,
                throttle: 200,
            ),
            'stats' => Inertia::live(
                fn () => [
                    'total' => Recording::count(),
                    'transcribed' => Recording::where('transcris', true)->count(),
                    'pending' => Recording::where('transcris', false)->count(),
                ],
                on: RecordingChanged::class,
                throttle: 200,
            ),
        ]);
    }
}
