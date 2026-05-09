<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\{OpenApi, SecurityScheme};
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Scramble::configure()
        ->withDocumentTransformers(function (OpenApi $openApi) {
            $openApi->secure(
                SecurityScheme::http('bearer')
            );
            $openApi->info->title = 'Leave Management API';
            $openApi->info->version = '1.0.0';
            $openApi->info->description = 'RESTful API untuk sistem manajemen cuti karyawan. Mendukung autentikasi konvensional dan OAuth Google.';
        });
    }
}
