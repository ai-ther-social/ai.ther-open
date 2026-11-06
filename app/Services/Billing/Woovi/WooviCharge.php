<?php

declare(strict_types=1);

namespace App\Services\Billing\Woovi;

final readonly class WooviCharge
{
    public function __construct(
        public string $correlationId,
        public string $identifier,
        public string $brCode,
        public ?string $qrCodeImage,
        public ?string $paymentLinkUrl,
        public string $paymentLinkId,
        public int $valueCents,
        public string $status,
        public ?string $expiresAt,
    ) {}

    /** @param array<string, mixed> $payload */
    public static function fromPayload(array $payload): self
    {
        /** @var array<string, mixed> $charge */
        $charge = $payload['charge'] ?? [];

        $brCode = $payload['brCode'] ?? $charge['brCode'] ?? null;
        $correlationId = $charge['correlationID'] ?? null;

        if (! is_string($brCode) || $brCode === '' || ! is_string($correlationId) || $correlationId === '') {
            throw new \UnexpectedValueException('Woovi returned a charge without a BR Code or correlation id.');
        }

        return new self(
            correlationId: $correlationId,
            identifier: (string) ($charge['identifier'] ?? ''),
            brCode: $brCode,
            qrCodeImage: $charge['qrCodeImage'] ?? null,
            paymentLinkUrl: $charge['paymentLinkUrl'] ?? null,
            paymentLinkId: (string) ($charge['paymentLinkID'] ?? ''),
            valueCents: (int) ($charge['value'] ?? 0),
            status: (string) ($charge['status'] ?? 'ACTIVE'),
            expiresAt: $charge['expiresDate'] ?? null,
        );
    }
}
