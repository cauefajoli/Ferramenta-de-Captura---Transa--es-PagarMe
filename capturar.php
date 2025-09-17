<?php
require_once 'config.php';
require_once 'services/pagarme_service.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['charge_id'])) {
    $chargeId = $_POST['charge_id'];

    $captureResponse = captureCharge($chargeId);
    header('Location: capturar-pagamentos.php');
    exit;
}

header('Location: capturar-pagamentos.php');
exit;
?>