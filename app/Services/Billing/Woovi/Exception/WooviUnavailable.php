<?php

declare(strict_types=1);

namespace App\Services\Billing\Woovi\Exception;

/**
 * Woovi recusou a requisição sem criar cobrança nenhuma: credencial inválida,
 * ausente ou incompleta. É seguro cair para o próximo provedor.
 *
 * Contraste com {@see WooviRequestFailed}: um timeout pode ter criado a
 * cobrança antes de a resposta se perder, e criar outra no Stripe geraria um
 * segundo QR Code pagável para a mesma compra.
 */
class WooviUnavailable extends WooviException {}
