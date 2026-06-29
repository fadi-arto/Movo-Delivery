<?php

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    App\Providers\RepositoryServiceProvider::class,
    App\Providers\ApiResponseServiceProvider::class,
    App\Providers\PaginationServiceProvider::class,
];
