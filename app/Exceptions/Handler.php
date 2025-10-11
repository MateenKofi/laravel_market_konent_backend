<?php

namespace App\Exceptions;

use App\Helpers\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->renderable(function (Throwable $e) {
            return $this->handleException($e);
        });
    }

    /**
     * Handle exceptions and return consistent JSON responses.
     *
     * @param Throwable $e
     * @return JsonResponse
     */
    protected function handleException(Throwable $e): JsonResponse
    {
        // Handle ValidationException
        if ($e instanceof ValidationException) {
            return ApiResponse::validationError($e->errors(), $e->getMessage());
        }

        // Handle ModelNotFoundException (404)
        if ($e instanceof ModelNotFoundException) {
            return ApiResponse::notFound('Resource not found');
        }

        // Handle NotFoundHttpException (404 for routes)
        if ($e instanceof NotFoundHttpException) {
            return ApiResponse::notFound('Endpoint not found');
        }

        // Handle AuthenticationException (401)
        if ($e instanceof AuthenticationException) {
            return ApiResponse::unauthorized('Authentication required');
        }

        // Handle UnauthorizedHttpException (401)
        if ($e instanceof UnauthorizedHttpException) {
            return ApiResponse::unauthorized('Unauthorized access');
        }

        // Handle MethodNotAllowedHttpException (405)
        if ($e instanceof MethodNotAllowedHttpException) {
            return ApiResponse::error('Method not allowed', null, 405);
        }

        // Handle all other exceptions (500)
        return ApiResponse::serverError('Internal server error', [
            'exception' => config('app.debug') ? $e->getMessage() : 'Something went wrong',
            'file' => config('app.debug') ? $e->getFile() : null,
            'line' => config('app.debug') ? $e->getLine() : null,
        ]);
    }

    /**
     * Convert an authentication exception into an unauthenticated response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Illuminate\Auth\AuthenticationException  $exception
     * @return \Illuminate\Http\JsonResponse
     */
    protected function unauthenticated($request, AuthenticationException $exception)
    {
        return ApiResponse::unauthorized('Authentication required');
    }
}
