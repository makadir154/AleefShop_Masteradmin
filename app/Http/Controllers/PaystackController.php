<?php

namespace App\Http\Controllers;

use App\Models\PaymentRequest;
use App\Traits\Processor;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class PaystackController extends Controller
{
    use Processor;

    private PaymentRequest $payment;

    public function __construct(PaymentRequest $payment)
    {
        $gateway = $this->payment_config('paystack', 'payment_config');
        $values = null;

        if ($gateway?->mode === 'live') {
            $values = json_decode($gateway->live_values);
        } elseif ($gateway?->mode === 'test') {
            $values = json_decode($gateway->test_values);
        }

        if ($values) {
            Config::set('paystack', [
                'publicKey' => env('PAYSTACK_PUBLIC_KEY', $values->public_key ?? null),
                'secretKey' => env('PAYSTACK_SECRET_KEY', $values->secret_key ?? null),
                'paymentUrl' => rtrim(env('PAYSTACK_PAYMENT_URL', 'https://api.paystack.co'), '/'),
                'merchantEmail' => env('MERCHANT_EMAIL', $values->merchant_email ?? null),
            ]);
        }

        $this->payment = $payment;
    }

    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_id' => ['required', 'uuid'],
        ]);

        if ($validator->fails()) {
            return response()->json(
                $this->response_formatter(
                    GATEWAYS_DEFAULT_400,
                    null,
                    $this->error_processor($validator)
                ),
                400
            );
        }

        $data = $this->payment::query()
            ->whereKey((string) $request->string('payment_id'))
            ->where('is_paid', false)
            ->first();

        if (! $data) {
            return response()->json($this->response_formatter(GATEWAYS_DEFAULT_204), 200);
        }

        return view('payment-views.paystack', compact('data'));
    }

    public function redirectToGateway(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'uuid'],
        ]);

        $payment = $this->payment::query()
            ->whereKey($validated['token'])
            ->where('is_paid', false)
            ->first();

        if (! $payment) {
            return response()->json(['message' => 'Payment request not found or already paid.'], 404);
        }

        $secretKey = (string) config('paystack.secretKey');
        $baseUrl = rtrim((string) config('paystack.paymentUrl', 'https://api.paystack.co'), '/');

        if ($secretKey === '') {
            return response()->json(['message' => 'Paystack is not configured.'], 503);
        }

        $payer = json_decode($payment->payer_information ?? '{}');
        $email = filter_var($payer->email ?? null, FILTER_VALIDATE_EMAIL)
            ? $payer->email
            : config('paystack.merchantEmail');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['message' => 'A valid payer email is required.'], 422);
        }

        $reference = 'ALEFMART-'.Str::upper(Str::random(24));
        $amount = (int) round(((float) $payment->payment_amount) * 100);

        try {
            $response = Http::acceptJson()
                ->withToken($secretKey)
                ->timeout(30)
                ->retry(2, 250)
                ->post($baseUrl.'/transaction/initialize', [
                    'email' => $email,
                    'amount' => $amount,
                    'currency' => strtoupper((string) $payment->currency_code),
                    'reference' => $reference,
                    'callback_url' => route('paystack.callback'),
                    'metadata' => [
                        'payment_id' => (string) $payment->getKey(),
                        'orderID' => (string) $payment->attribute_id,
                        'cancel_action' => url('/payment-cancel'),
                    ],
                ]);
        } catch (Throwable $exception) {
            Log::error('Paystack transaction initialization failed.', [
                'payment_id' => $payment->getKey(),
                'exception' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Unable to connect to Paystack.'], 502);
        }

        if (! $this->isSuccessfulPaystackResponse($response)) {
            Log::warning('Paystack rejected transaction initialization.', [
                'payment_id' => $payment->getKey(),
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return response()->json([
                'message' => data_get($response->json(), 'message', 'Unable to initialize payment.'),
            ], 422);
        }

        $authorizationUrl = data_get($response->json(), 'data.authorization_url');

        if (! is_string($authorizationUrl) || $authorizationUrl === '') {
            return response()->json(['message' => 'Paystack returned an invalid authorization URL.'], 502);
        }

        return redirect()->away($authorizationUrl);
    }

    public function handleGatewayCallback(Request $request)
    {
        $reference = (string) ($request->query('reference') ?: $request->query('trxref'));

        if ($reference === '') {
            return response()->json(['message' => 'Missing Paystack transaction reference.'], 400);
        }

        $secretKey = (string) config('paystack.secretKey');
        $baseUrl = rtrim((string) config('paystack.paymentUrl', 'https://api.paystack.co'), '/');

        if ($secretKey === '') {
            return response()->json(['message' => 'Paystack is not configured.'], 503);
        }

        try {
            $response = Http::acceptJson()
                ->withToken($secretKey)
                ->timeout(30)
                ->retry(2, 250)
                ->get($baseUrl.'/transaction/verify/'.rawurlencode($reference));
        } catch (Throwable $exception) {
            Log::error('Paystack transaction verification failed.', [
                'reference' => $reference,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Unable to verify the Paystack payment.'], 502);
        }

        $details = $response->json();
        $paymentId = data_get($details, 'data.metadata.payment_id');
        $orderId = data_get($details, 'data.metadata.orderID');

        $paymentQuery = $this->payment::query();

        if (is_string($paymentId) && Str::isUuid($paymentId)) {
            $paymentQuery->whereKey($paymentId);
        } elseif ($orderId !== null && $orderId !== '') {
            $paymentQuery->where('attribute_id', $orderId);
        } else {
            return response()->json(['message' => 'Paystack metadata is missing the payment identifier.'], 422);
        }

        $payment = $paymentQuery->first();

        if (! $payment) {
            return response()->json(['message' => 'Payment request not found.'], 404);
        }

        $verified = $this->isSuccessfulPaystackResponse($response)
            && data_get($details, 'data.status') === 'success'
            && hash_equals($reference, (string) data_get($details, 'data.reference', ''))
            && (int) data_get($details, 'data.amount', -1) === (int) round(((float) $payment->payment_amount) * 100)
            && strtoupper((string) data_get($details, 'data.currency', '')) === strtoupper((string) $payment->currency_code);

        if (! $verified) {
            Log::warning('Paystack callback did not pass server-side verification.', [
                'payment_id' => $payment->getKey(),
                'reference' => $reference,
                'http_status' => $response->status(),
                'gateway_status' => data_get($details, 'data.status'),
            ]);

            if (is_string($payment->failure_hook) && function_exists($payment->failure_hook)) {
                call_user_func($payment->failure_hook, $payment);
            }

            return $this->payment_response($payment, 'fail');
        }

        [$payment, $newlyPaid] = DB::transaction(function () use ($payment, $reference): array {
            $locked = $this->payment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((bool) $locked->is_paid) {
                return [$locked, false];
            }

            $locked->forceFill([
                'payment_method' => 'paystack',
                'is_paid' => true,
                'transaction_id' => $reference,
            ])->save();

            return [$locked->fresh(), true];
        }, 3);

        if ($newlyPaid && is_string($payment->success_hook) && function_exists($payment->success_hook)) {
            call_user_func($payment->success_hook, $payment);
        }

        return $this->payment_response($payment, 'success');
    }

    private function isSuccessfulPaystackResponse(Response $response): bool
    {
        return $response->successful() && data_get($response->json(), 'status') === true;
    }
}
