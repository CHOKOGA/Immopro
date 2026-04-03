<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\VercelServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    VercelServiceProvider::class,
];
