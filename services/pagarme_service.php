<?php

function callPagarmeApi($method, $endpoint, $data = []) {
    $secretKey = PAGARME_SECRET_KEY;
    $apiUrl = PAGARME_API_URL . $endpoint;
    $encodedAuth = base64_encode($secretKey . ':');
    $headers = [
        'accept: application/json',
        'content-type: application/json',
        'Authorization: Basic ' . $encodedAuth
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if (!empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        return json_decode($response);
    }
    
    error_log("Erro na API Pagar.me: HTTP $httpCode - Endpoint: $endpoint - Response: " . $response);
    return null;
}

function getPendingCharges() {
    return callPagarmeApi('GET', '/charges?status=pending');
}

function getAllRecipients() {
    $allRecipients = [];
    $page = 1;
    $size = 100;
    $hasNext = false;

    do {
        $endpoint = "/recipients?page={$page}&size={$size}";
        $response = callPagarmeApi('GET', $endpoint);

        if ($response && isset($response->data) && !empty($response->data)) {
            $allRecipients = array_merge($allRecipients, $response->data);
            $hasNext = isset($response->paging->has_next) && $response->paging->has_next;
            
            $page++;
        } else {
            $hasNext = false;
        }

    } while ($hasNext);

    return (object)['data' => $allRecipients];
}

function getChargeDetails($chargeId) {
    return callPagarmeApi('GET', "/charges/{$chargeId}");
}


function captureCharge($chargeId, $payload = []) {
    $endpoint = "/charges/{$chargeId}/capture";
    return callPagarmeApi('POST', $endpoint, $payload);
}