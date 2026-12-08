<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('content:cleanup', function (\App\Services\ContentMediaCleanup $cleanup) {
    if (! $cleanup->run()) { $this->error('Some content media could not be deleted; retry after resolving storage errors.'); return 1; }
    $this->info('Content cleanup completed.'); return 0;
})->purpose('Purge expired content and retry pending private media deletion');

\Illuminate\Support\Facades\Schedule::command('content:cleanup')->daily()->withoutOverlapping();
