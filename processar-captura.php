<?php
session_start();
require_once 'config.php';
require_once 'services/pagarme_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['charge_id'])) {
    header('Location: capturar-pagamentos.php');
    exit;
}

$chargeId = $_POST['charge_id'];

$split_payload = [];
foreach ($_POST['split_recipient_id'] as $key => $recipientId) {
    $split_item = [
        'recipient_id' => $recipientId,
        'type' => $_POST['split_type'][$key],
        'amount' => (int) ($_POST['split_value'][$key] * 100),
        'options' => [
            'liable' => (isset($_POST['split_liable'][$key]) && $_POST['split_liable'][$key] === 'true'),
            'charge_processing_fee' => (isset($_POST['split_charge_fee'][$key]) && $_POST['split_charge_fee'][$key] === 'true'),
            'charge_remainder_fee' => (isset($_POST['split_charge_remainder_fee'][$key]) && $_POST['split_charge_remainder_fee'][$key] === 'true'),
        ]
    ];
    $split_payload[] = $split_item;
}

$payload = ['split' => $split_payload];

$response = captureCharge($chargeId, $payload);

if ($response && ($response->status == 'paid' || $response->status == 'partial_capture')) {
    $_SESSION['flash_message'] = "A transação <strong class=\"font-monospace\">{$chargeId}</strong> foi capturada com sucesso!";
} else {
    $errorMessage = "não pôde ser capturada. Verifique os logs da API.";
    if (!empty($response->errors)) {
        $firstError = reset($response->errors);
        $errorMessage = "falhou na captura: " . htmlspecialchars($firstError[0]);
    }
    $_SESSION['flash_message_error'] = "<strong>Erro!</strong> A transação <strong class=\"font-monospace\">{$chargeId}</strong> {$errorMessage}";
}

header('Location: capturar-pagamentos.php');
exit;