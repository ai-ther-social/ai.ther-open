<?php

declare(strict_types=1);

namespace App\Jobs\Middleware;

use Closure;
use Illuminate\Support\Facades\App;

/**
 * Laravel does not reset the application locale between queued jobs: a job
 * (or a notification/mail it sends) that switches locale would otherwise leak
 * it into every job the same worker handles next. Snapshot the locale before
 * the job and restore it afterwards.
 */
class PreserveLocale
{
    /**
     * @param  Closure(object): mixed  $next
     */
    public function handle(object $job, Closure $next): mixed
    {
        $locale = App::getLocale();

        try {
            return $next($job);
        } finally {
            App::setLocale($locale);
        }
    }
}
