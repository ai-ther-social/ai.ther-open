<?php

declare(strict_types=1);

namespace App\Http\Controllers\Meta;

use App\Http\Controllers\Controller;
use App\Services\Social\ThreadsCallback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ThreadsCallbackController extends Controller
{
    public function __construct(private readonly ThreadsCallback $threadsCallback) {}

    public function deauthorizeInfo(): JsonResponse
    {
        return response()->json(['status' => 'ready', 'method' => 'POST']);
    }

    public function deauthorize(Request $request): JsonResponse
    {
        $payload = $this->signedPayload($request);

        if (! $userId = $this->userId($payload)) {
            return response()->json(['error' => 'Invalid signed_request.'], 400);
        }

        $this->threadsCallback->disconnect($userId);

        return response()->json(['success' => true]);
    }

    public function dataDeletionInfo(): JsonResponse
    {
        return response()->json(['status' => 'ready', 'method' => 'POST']);
    }

    public function dataDeletion(Request $request): JsonResponse
    {
        $payload = $this->signedPayload($request);

        if (! $userId = $this->userId($payload)) {
            return response()->json(['error' => 'Invalid signed_request.'], 400);
        }

        $this->threadsCallback->disconnect($userId);
        $deletion = $this->threadsCallback->createDeletionRequest($userId);

        return response()->json([
            'url' => route('meta.threads.data-deletion.status', $deletion['confirmation_code']),
            'confirmation_code' => $deletion['confirmation_code'],
        ]);
    }

    public function deletionStatus(string $confirmationCode): JsonResponse
    {
        $status = $this->threadsCallback->deletionStatus($confirmationCode);

        abort_if($status === null, 404);

        return response()->json($status);
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    private function userId(?array $payload): ?string
    {
        $userId = $payload['user_id'] ?? null;

        if (! is_string($userId) && ! is_int($userId)) {
            return null;
        }

        $userId = (string) $userId;

        return $userId !== '' && strlen($userId) <= 255 ? $userId : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function signedPayload(Request $request): ?array
    {
        $signedRequest = $request->input('signed_request');

        return $this->threadsCallback->payload(is_string($signedRequest) ? $signedRequest : null);
    }
}
