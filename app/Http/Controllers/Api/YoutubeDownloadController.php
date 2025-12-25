<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\Process\Process;
use App\Jobs\DownloadYoutubeVideo;

class YoutubeDownloadController extends Controller
{
    public function download(Request $request)
    {
        $request->validate([
            'url' => ['required', 'url']
        ]);

        if (!preg_match('/(youtube\.com|youtu\.be)/', $request->url)) {
            return response()->json(['message' => 'Invalid YouTube URL'], 422);
        }

        $fileName = 'yt_' . uniqid() . '.mp4';

        DownloadYoutubeVideo::dispatch($request->url, $fileName);

        return response()->json([
            'message' => 'Download started',
            'file' => $fileName,
            'status' => 'processing'
        ], 202);
    }
    public function formats(Request $request)
    {
        $request->validate(['url' => 'required|url']);

        $process = new Process([
            'yt-dlp',
            '--cookies', storage_path('app/cookies.txt'),  // ← THIS LINE ADDED
            '-F',
            $request->url
        ]);

        $process->run();

        if (!$process->isSuccessful()) {
            return response()->json(['message' => 'Failed to fetch formats: ' . $process->getErrorOutput()], 500);
        }

        return response()->json(['raw' => $process->getOutput()]);
    }
    public function downloadFormat(Request $request)
    {
        $request->validate([
            'url' => 'required|url',
            'format_id' => 'required|string',
        ]);

        $fileName = 'yt_' . uniqid() . '_' . $request->format_id . '.mp4';

        DownloadYoutubeVideo::dispatch($request->url, $fileName, $request->format_id);

        return response()->json([
            'message' => 'Download queued',
            'file' => $fileName
        ], 202);
    }
}
