<?php

namespace App\Http\Controllers;

use App\Models\Recording;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DownloadController extends Controller
{
    public function download(Recording $recording)
    {
        if (!Storage::disk('local')->exists($recording->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($recording->file_path, $recording->file_name);
    }
}
