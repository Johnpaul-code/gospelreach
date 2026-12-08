<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class VideoInspector
{
    public function validate(UploadedFile $file): void
    {
        $path = $file->getRealPath();
        $probe = new Process([config('content.ffprobe'), '-v', 'error', '-protocol_whitelist', 'file,pipe',
            '-enable_drefs', '0', '-show_entries', 'format=format_name:stream=codec_type', '-of', 'json', $path]);
        $decode = new Process([config('content.ffmpeg'), '-nostdin', '-v', 'error', '-xerror', '-err_detect', 'explode',
            '-protocol_whitelist', 'file,pipe', '-enable_drefs', '0', '-i', $path, '-map', '0:v', '-map', '0:a?', '-threads', '1', '-f', 'null', '-']);
        $probe->setTimeout((float) config('content.video_timeout')); $decode->setTimeout((float) config('content.video_timeout'));
        try {
            $probe->run();
            if ($probe->getExitCode() === 127) { report(new \RuntimeException('FFprobe is unavailable.')); abort(503, 'Video inspection is unavailable. Please try later.'); }
            $data = json_decode($probe->getOutput(), true);
            $formats = explode(',', $data['format']['format_name'] ?? '');
            $hasVideo = collect($data['streams'] ?? [])->contains(fn ($stream) => ($stream['codec_type'] ?? null) === 'video');
            if (! $probe->isSuccessful() || $probe->getErrorOutput() !== '' || ! in_array('mp4', $formats, true) || ! $hasVideo) {
                throw ValidationException::withMessages(['files' => 'The video must be a valid MP4 containing video.']);
            }
            $decode->run();
            if ($decode->getExitCode() === 127) { report(new \RuntimeException('FFmpeg is unavailable.')); abort(503, 'Video inspection is unavailable. Please try later.'); }
            if (! $decode->isSuccessful() || $decode->getErrorOutput() !== '') throw ValidationException::withMessages(['files' => 'The MP4 is malformed or incomplete.']);
        } catch (ProcessTimedOutException $error) {
            throw ValidationException::withMessages(['files' => 'Video inspection timed out. Please try another file.']);
        } catch (\Symfony\Component\Process\Exception\RuntimeException $error) {
            report(new \RuntimeException('Video inspection service is unavailable.'));
            abort(503, 'Video inspection is unavailable. Please try later.');
        }
    }
}
