<?php

declare(strict_types=1);

namespace App\Services\Billing\Woovi\Exception;

/**
 * A Woovi pode ou não ter criado a cobrança. Não caia para outro provedor
 * automaticamente: um segundo QR Code pagável é pior que uma falha visível.
 */
class WooviRequestFailed extends WooviException {}
