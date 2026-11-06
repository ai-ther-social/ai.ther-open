<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\Billing\ProcessWooviChargeEvent;
use App\Services\Billing\Woovi\WooviSignatureVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use JsonException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Woovi allows 100 seconds before it cancels a delivery, but a slow answer only
 * buys a retry, so the raw body is signed, parsed and acknowledged immediately
 * and the event is handled by a queued job.
 */
class WooviWebhookController extends Controller
{
    private const HANDLED_EVENTS = [
        'OPENPIX:CHARGE_COMPLETED',
        'OPENPIX:CHARGE_EXPIRED',
    ];

    public function handle(Request $request, WooviSignatureVerifier $verifier): Response
    {
        $rawBody = $request->getContent();

        try {
            $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            Log::warning('Woovi webhook rejected: body is not valid JSON');

            return response()->json(['message' => 'Invalid payload.'], Response::HTTP_BAD_REQUEST);
        }

        $event = is_array($payload) && is_string($payload['event'] ?? null) ? $payload['event'] : null;
        $correlationId = is_array($payload) ? data_get($payload, 'charge.correlationID') : null;

        // The registration handshake carries no charge, and the docs never say
        // it is signed. Answering it is what keeps the webhook active, and it
        // grants nothing, so it is the one case we accept without a signature.
        if (! is_array($payload) || ! array_key_exists('charge', $payload)) {
            Log::info('Woovi webhook ignored', ['event' => $event, 'correlation_id' => $correlationId]);

            return $this->acknowledged();
        }

        if (! $verifier->verify(
            $rawBody,
            (string) $request->header('x-webhook-signature'),
            $request->header('x-openpix-signature'),
        )) {
            Log::warning('Woovi webhook rejected: invalid signature');

            return response()->json(['message' => 'Invalid webhook signature.'], Response::HTTP_UNAUTHORIZED);
        }

        if ($event === null || ! in_array($event, self::HANDLED_EVENTS, true)
            || ! is_string($correlationId) || $correlationId === '') {
            Log::info('Woovi webhook ignored', ['event' => $event, 'correlation_id' => $correlationId]);

            return $this->acknowledged();
        }

        ProcessWooviChargeEvent::dispatch($payload, $event);

        return $this->acknowledged();
    }

    private function acknowledged(): Response
    {
        return response()->noContent(Response::HTTP_OK);
    }
}
