<?php

namespace App\Http\Middleware;

use App\Core\Request;
use App\Core\Response;

class RateLimitMiddleware
{
    private $limits = [
        'api' => [
            'requests' => 100, // 100 requests
            'window' => 900,   // 15 minutes
        ],
        'auth' => [
            'requests' => 5,   // 5 login attempts
            'window' => 300,   // 5 minutes
        ],
        'general' => [
            'requests' => 60,  // 60 requests
            'window' => 60,    // 1 minute
        ]
    ];

    public function handle(Request $request, Response $response)
    {
        $clientIp = $request->ip();
        $path = $request->uri();
        
        // Determine rate limit type
        $limitType = $this->getLimitType($path);
        $limit = $this->limits[$limitType];
        
        $key = "rate_limit:{$limitType}:{$clientIp}";
        $now = time();
        
        // Initialize or get existing rate limit data
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'count' => 1,
                'reset_time' => $now + $limit['window'],
                'first_request' => $now
            ];
        } else {
            $rateData = $_SESSION[$key];
            
            // Reset if window has passed
            if ($now > $rateData['reset_time']) {
                $rateData = [
                    'count' => 1,
                    'reset_time' => $now + $limit['window'],
                    'first_request' => $now
                ];
            } else {
                $rateData['count']++;
            }
            
            $_SESSION[$key] = $rateData;
            
            // Check if limit exceeded
            if ($rateData['count'] > $limit['requests']) {
                $retryAfter = $rateData['reset_time'] - $now;
                
                if ($this->isApiRequest($request)) {
                    $response->header('Retry-After', $retryAfter);
                    $response->json([
                        'error' => 'Too Many Requests',
                        'message' => 'Rate limit exceeded',
                        'retry_after' => $retryAfter,
                        'code' => 429
                    ], 429);
                    exit;
                } else {
                    http_response_code(429);
                    die("Too many requests. Please try again in {$retryAfter} seconds.");
                }
            }
        }
        
        // Set rate limit headers for API
        if ($this->isApiRequest($request)) {
            $rateData = $_SESSION[$key];
            $remaining = max(0, $limit['requests'] - $rateData['count']);
            
            $response->header('X-RateLimit-Limit', $limit['requests']);
            $response->header('X-RateLimit-Remaining', $remaining);
            $response->header('X-RateLimit-Reset', $rateData['reset_time']);
        }
    }

    private function getLimitType(string $path): string
    {
        if (strpos($path, '/api/') === 0) {
            return 'api';
        }
        
        if (strpos($path, '/auth/') === 0) {
            return 'auth';
        }
        
        return 'general';
    }

    private function isApiRequest(Request $request): bool
    {
        return strpos($request->uri(), '/api/') === 0;
    }
}