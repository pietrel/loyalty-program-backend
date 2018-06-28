<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class Handler extends ExceptionHandler
{
    protected $dontReport = [
        LoyaltyRuleException::class,
    ];

    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    public function report(Exception $exception)
    {
        parent::report($exception);
    }

    public function render($request, Exception $exception)
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            $response = $this->renderApiException($exception);
            $response->headers->set('X-Clacks-Overhead', 'GNU Terry Pratchett');

            return $response;
        }

        return parent::render($request, $exception);
    }

    protected function renderApiException(Exception $exception)
    {
        if ($exception instanceof LoyaltyRuleException) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->getStatusCode());
        }

        if ($exception instanceof ValidationException) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $exception->errors(),
            ], $exception->status);
        }

        if ($exception instanceof AuthenticationException) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if ($exception instanceof AuthorizationException || $exception instanceof UnauthorizedException) {
            return response()->json([
                'message' => 'Forbidden.',
            ], 403);
        }

        if ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
            return response()->json([
                'message' => 'Resource not found.',
            ], 404);
        }

        if ($exception instanceof MethodNotAllowedHttpException) {
            return response()->json([
                'message' => 'Method not allowed.',
            ], 405);
        }

        if ($exception instanceof TooManyRequestsHttpException) {
            return response()->json([
                'message' => 'Too many requests.',
            ], 429, $exception->getHeaders());
        }

        if ($exception instanceof HttpExceptionInterface) {
            return response()->json([
                'message' => $exception->getMessage() ?: 'HTTP error.',
            ], $exception->getStatusCode(), $exception->getHeaders());
        }

        $payload = [
            'message' => config('app.debug') ? $exception->getMessage() : 'Internal server error.',
        ];

        return response()->json($payload, 500);
    }
}
