<?php
declare(strict_types=1);

function razorpay_request(string $method, string $resource, array $config, ?array $payload = null): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL is required for Razorpay payments.');
    }
    $curl = curl_init('https://api.razorpay.com/v1/' . ltrim($resource, '/'));
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_USERPWD => $config['key_id'] . ':' . $config['key_secret'],
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    ];
    if ($payload !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_THROW_ON_ERROR);
    }
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if ($response === false) {
        error_log('Razorpay API transport error: ' . $curlError);
        throw new RuntimeException('The payment service is temporarily unavailable. Please try again.');
    }
    $data = json_decode($response, true);
    if (!is_array($data) || $status < 200 || $status >= 300) {
        error_log('Razorpay API returned HTTP ' . $status . '.');
        throw new RuntimeException('The payment service could not complete this request. Please try again.');
    }
    return $data;
}
