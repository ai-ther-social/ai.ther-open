<?php

declare(strict_types=1);

return [
    /*
    | Send HSTS on secure production responses. Subdomains must themselves be
    | HTTPS-only before enabling (ai.ther.social and admin.ther.social are).
    */
    'hsts' => (bool) env('SECURITY_HSTS', true),
];
