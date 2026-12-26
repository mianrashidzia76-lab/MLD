<?php

namespace App\Http\Middleware;

use App\Services\PublicIntake;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WebsiteIntakeOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        PublicIntake::enabled();
        $origin = config('public_intake.website_origin');
        abort_unless(is_string($origin) && preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]+)?$~D', $origin), 503);
        abort_unless($request->headers->get('Origin') === $origin, 403);

        if ($request->isMethod('OPTIONS')) {
            abort_unless($request->headers->get('Access-Control-Request-Method') === 'POST', 405);
        } else {
            abort_unless($request->headers->get('X-MLD-Intake') === 'website', 403);
            abort_unless($request->getContentTypeFormat() === 'form' &&
                str_starts_with(strtolower($request->headers->get('Content-Type', '')), 'multipart/form-data;'), 415);
        }

        $response = $next($request);
        $response->headers->set('Access-Control-Allow-Origin', $origin);
        $response->headers->set('Access-Control-Allow-Methods', 'POST');
        $response->headers->set('Access-Control-Allow-Headers', 'X-MLD-Intake');
        $response->headers->set('Cache-Control', 'no-store');
        $response->setVary('Origin', false);

        return $response;
    }
}
