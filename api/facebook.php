<?php
/** SMERT Facebook Graph API helper. */

require_once __DIR__ . '/../config/facebook.php';

if (!function_exists('facebookRequest')) {
    function facebookRequest(string $endpoint, array $params = [], string $method = 'GET'): array
    {
        $token = trim((string) FB_PAGE_ACCESS_TOKEN);
        if ($token === '' || strpos($token, 'PUT_YOUR_') === 0) {
            return ['success' => false, 'error' => 'Facebook Page Access Token is not configured.'];
        }

        $version = trim((string) FB_GRAPH_VERSION, '/');
        $endpoint = ltrim($endpoint, '/');
        $url = 'https://graph.facebook.com/' . $version . '/' . $endpoint;
        $method = strtoupper($method);
        $params['access_token'] = $token;
        $body = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        if ($method === 'GET') {
            $url .= '?' . $body;
        }
        if (!function_exists('curl_init')) {
            return ['success' => false, 'error' => 'PHP cURL extension is not enabled. Enable extension=curl in php.ini and restart Apache.'];
        }

        $ch = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ];
        if ($method !== 'GET') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $options);
        $raw = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['success' => false, 'error' => 'Facebook connection failed: ' . $curlError, 'http_code' => $httpCode];
        }
        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return ['success' => false, 'error' => 'Facebook returned an invalid JSON response.', 'http_code' => $httpCode];
        }
        if (isset($decoded['error']) || $httpCode >= 400) {
            $fbError = $decoded['error'] ?? [];
            return [
                'success' => false,
                'error' => $fbError['message'] ?? ('Facebook HTTP error ' . $httpCode),
                'facebook_error' => $fbError,
                'http_code' => $httpCode,
            ];
        }
        return ['success' => true, 'data' => $decoded, 'http_code' => $httpCode];
    }
}

if (!function_exists('facebookGetPage')) {
    function facebookGetPage(): array
    {
        return facebookRequest((string) FB_PAGE_ID, ['fields' => 'id,name,link']);
    }
}

if (!function_exists('facebookGetPosts')) {
    function facebookGetPosts(int $limit = 25): array
    {
        return facebookRequest((string) FB_PAGE_ID . '/posts', [
            'fields' => 'id,message,created_time,permalink_url,from{id,name}',
            'limit' => max(1, min($limit, 100)),
        ]);
    }
}

if (!function_exists('facebookCreatePost')) {
    function facebookCreatePost(string $message): array
    {
        $message = trim($message);
        if ($message === '') {
            return ['success' => false, 'error' => 'Post message cannot be empty.'];
        }
        return facebookRequest((string) FB_PAGE_ID . '/feed', ['message' => $message], 'POST');
    }
}
