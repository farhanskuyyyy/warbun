<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class WorkspaceResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->header('X-Warbun-Workspace') !== '1' || ! $request->acceptsHtml()) {
            return $response;
        }

        $response->headers->set('Cache-Control', 'private, no-store');
        $response->setVary('X-Warbun-Workspace', false);
        if ($response instanceof RedirectResponse) {
            $response->headers->set('X-Warbun-Location', $response->getTargetUrl());
            $response->headers->remove('Location');
            $response->setStatusCode(204);
            $response->setContent('');
        }

        return $response;
    }
}
