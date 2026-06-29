<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ConvertCamelCaseToSnakeCase
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->replace($this->convertKeysToSnakeCase($request->all()));

        return $next($request);
    }

    /**
     * @param  array<string|int, mixed>  $data
     * @return array<string|int, mixed>
     */
    private function convertKeysToSnakeCase(array $data): array
    {
        $converted = [];

        foreach ($data as $key => $value) {
            $snakeKey = is_string($key) ? Str::snake($key) : $key;
            $converted[$snakeKey] = is_array($value)
                ? $this->convertKeysToSnakeCase($value)
                : $value;
        }

        return $converted;
    }
}
