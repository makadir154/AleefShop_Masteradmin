<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontReport = [
        //
    ];

    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register()
    {
        $this->reportable(function (Throwable $e) {
            // Exceptions are still recorded by Laravel's normal logger.
        });
    }

    /**
     * Keep Store Panel production responses free of stack traces/SQL/path details even
     * when a server is accidentally deployed with APP_DEBUG=true.
     */
    public function render($request, Throwable $e)
    {
        // On the local development server show Laravel's real exception page
        // instead of the opaque StorePanel request-ID page. Production remains
        // protected by the generic 500 response below.
        if ($request instanceof Request
            && in_array($request->getHost(), ['127.0.0.1', 'localhost'], true)
            && config('app.debug')) {
            return parent::render($request, $e);
        }

        $isStorePanel = $request instanceof Request
            && ($request->is('store-erp') || $request->is('store-erp/*'));

        if ($isStorePanel
            && ! $e instanceof ValidationException
            && ! $e instanceof AuthenticationException
            && ! ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500)) {
            $this->report($e);

            $requestId = (string) \Illuminate\Support\Str::uuid();
            \Illuminate\Support\Facades\Log::error('StorePanel request failed', [
                'request_id' => $requestId,
                'exception' => $e,
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'The request could not be completed. Please try again.',
                    'request_id' => $requestId,
                ], 500);
            }

            return response()->view('errors.500', ['requestId' => $requestId], 500);
        }

        return parent::render($request, $e);
    }
}
