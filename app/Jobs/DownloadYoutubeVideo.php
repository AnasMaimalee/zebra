<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DownloadYoutubeVideo implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $url,
        public string $fileName,
        public ?string $formatId = null
    ) {}

    public function handle(): void
    {
        $fullPath = storage_path("app/public/{$this->fileName}");

        $baseCommand = [
            'yt-dlp',
            '--cookies', storage_path('app/cookies.txt'),  // ← ADD THIS
            '--no-playlist',
            '--newline',
            '-o', $fullPath,
            $this->url
        ];

        if ($this->formatId) {
            $command = ['yt-dlp', '--cookies', storage_path('app/cookies.txt'), '-f', $this->formatId] + $baseCommand;
        } else {
            $command = ['yt-dlp', '--cookies', storage_path('app/cookies.txt'), '-f', 'bestvideo[height<=1080]+bestaudio/best', '--merge-output-format', 'mp4'] + $baseCommand;
        }

        $command = ['yt-dlp', '--no-playlist', '--newline', '-o', $fullPath, $this->url];

        if ($this->formatId) {
            $command = ['yt-dlp', '-f', $this->formatId, '--no-playlist', '--newline', '-o', $fullPath, $this->url];
        } else {
            $command = [
                'yt-dlp',
                '-f', 'bestvideo[height<=720]+bestaudio/best[height<=720]',
                '--merge-output-format', 'mp4',
                '--no-playlist',
                '--newline',
                '-o', $fullPath,
                $this->url
            ];
        }

        Log::info('Starting yt-dlp download', [
            'url' => $this->url,
            'format' => $this->formatId,
            'file' => $this->fileName,
            'command' => implode(' ', $command)
        ]);

        $process = new Process($command);
        $process->setTimeout(600); // 10 minutes max
        $process->run();

        if (!$process->isSuccessful()) {
            Log::error('YouTube download FAILED', [
                'url' => $this->url,
                'file' => $this->fileName,
                'format' => $this->formatId,
                'error_output' => $process->getErrorOutput(),
                'output' => $process->getOutput(),
            ]);

            // Clean up empty/partially failed file
            if (file_exists($fullPath) && filesize($fullPath) < 10000) {
                @unlink($fullPath);
            }
            return;
        }

        Log::info('YouTube download SUCCESS', [
            'file' => $this->fileName,
            'size' => filesize($fullPath) . ' bytes'
        ]);
    }

    public function failed(\Throwable $exception)
    {
        Log::error('Download job completely failed', [
            'exception' => $exception->getMessage(),
            'file' => $this->fileName
        ]);
    }
}
