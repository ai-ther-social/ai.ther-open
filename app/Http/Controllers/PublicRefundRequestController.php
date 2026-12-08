<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicRefundRequestRequest;
use App\Models\RefundRequest;
use App\Support\Billing\CreateRefundRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicRefundRequestController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('marketing/RefundRequest', [
            'reasons' => RefundRequest::REASONS,
            'paymentMethods' => RefundRequest::PAYMENT_METHODS,
            'submittedProtocol' => $request->session()->get('public_refund_request_protocol'),
        ]);
    }

    public function store(
        StorePublicRefundRequestRequest $request,
        CreateRefundRequest $createRefundRequest,
    ): RedirectResponse {
        $refundRequest = $createRefundRequest->createPublic($request->validated());

        return redirect()
            ->route('marketing.refund-request.create')
            ->with('public_refund_request_protocol', $refundRequest->protocol);
    }
}
