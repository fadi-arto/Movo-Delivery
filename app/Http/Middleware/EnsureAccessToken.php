<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class EnsureAccessToken
{

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $tokenType = JWTAuth::parseToken()->getPayload()->get('token_type', 'access');

            if ($tokenType === 'refresh') {
                throw new UnauthorizedHttpException('Bearer', 'Access token required.');
            }
        } catch (UnauthorizedHttpException $exception) {
            throw $exception;
        } catch (\Throwable) {
            // Let auth:api middleware handle invalid or missing tokens.
        }

        return $next($request);
    }
}
