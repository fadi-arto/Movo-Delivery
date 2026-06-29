<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ApiResponseService;

abstract class BaseApiController extends Controller
{
    public function __construct(
        protected readonly ApiResponseService $apiResponse,
    ) {}
}
