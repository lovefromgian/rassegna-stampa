<?php

use App\Support\Capture\CapturaException;
use App\Support\Capture\PageCapturer;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

test('lancia il programma unito, con il Chromium scelto solo se configurato', function (?string $chromium) {
    config(['capture.chromium' => $chromium]);
    Process::fake(['*' => Process::result(output: '{"ok":false,"error":"prova"}', exitCode: 1)]);

    expect(fn () => app(PageCapturer::class)->cattura('https://example.com'))->toThrow(CapturaException::class);

    Process::assertRan(fn ($p) => $p->command[1] === base_path('scripts/cattura/lib/capture.cjs')
        && in_array('--url=https://example.com', $p->command, true)
        && in_array('--chromium=/opt/chromium', $p->command, true) === ($chromium !== null));
})->with([null, '/opt/chromium']);

test('il programma unito si carica senza node_modules e dice se manca Chromium', function () {
    $dir = sys_get_temp_dir().'/cattura-'.Str::uuid();
    File::copyDirectory(base_path('scripts/cattura'), $dir);

    try {
        $r = Process::path($dir)->run(['node', $dir.'/lib/capture.cjs', '--url=https://example.com', '--out='.$dir, '--chromium=/non/esiste']);

        expect($r->exitCode())->toBe(1)
            ->and(json_decode($r->output(), true)['error'])->toBe('Chromium non trovato (/non/esiste).');
    } finally {
        File::deleteDirectory($dir);
    }
});
