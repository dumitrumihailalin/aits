<?php

namespace App\Filters;

use App\Models\VisitModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Counts public page views: successful HTML GET requests, excluding the admin
 * area, AJAX calls and obvious bots. Never breaks the page if logging fails.
 */
class VisitFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (! $request instanceof IncomingRequest
            || $request->getMethod() !== 'GET'
            || $request->isAJAX()
            || $response->getStatusCode() !== 200
            || ! str_contains($response->getHeaderLine('Content-Type') ?: 'text/html', 'text/html')
        ) {
            return;
        }

        $path = trim($request->getPath(), '/');
        if ($path === 'admin' || str_starts_with($path, 'admin/')) {
            return;
        }

        $agent = $request->getUserAgent();
        if ($agent->isRobot() || preg_match('/bot|crawl|spider|slurp|curl|wget|python|headless/i', $agent->getAgentString())) {
            return;
        }

        try {
            model(VisitModel::class)->logRequest($request);
        } catch (\Throwable $e) {
            log_message('error', 'Eroare contor vizite: ' . $e->getMessage());
        }
    }
}
