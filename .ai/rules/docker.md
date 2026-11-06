---
paths:
  - 'docker/**'
---

# Docker

## Name a user for every supervisord program that runs artisan
supervisord programs inherit `user=root` from the [supervisord] block unless they declare their own. php-fpm serves as www-data, and Laravel creates `storage/logs/laravel.log` with the owner of whoever writes first — so a root-run horizon/scheduler/reverb leaves the file root-owned and every later log write from a request dies with `Permission denied`, which surfaces as an HTTP 500. The exception handler cannot log either, so there is no trace: in production on 2026-10-15 this silently 500'd every Woovi webhook delivery, meaning a paying Pix customer would have received no access. Keep `user=www-data` (production) and `user=app` (dev) on reverb, horizon, scheduler and vite; `tests/Unit/Config/SupervisorConfigTest.php` fails if one goes back to inheriting root, and asserts the entrypoint's storage chown still targets the same user.
