<?php
session_start();
$pageTitle = 'Confirmar Captura com Split';
require_once 'config.php';
require_once 'services/pagarme_service.php';
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['charge_id'])) {
    header('Location: capturar-pagamentos.php');
    exit;
}

$chargeId = $_POST['charge_id'];

if (!isset($_POST['split_recipient_id']) || !is_array($_POST['split_recipient_id']) || empty($_POST['split_recipient_id'])) {
    $_SESSION['flash_message_error'] = 'Erro: É necessário informar ao menos um recebedor.';
    header('Location: split.php?charge_id=' . $chargeId);
    exit;
}

$types = $_POST['split_type'];
if (count(array_unique($types)) > 1) {
    $_SESSION['flash_message_error'] = 'Erro: Não é permitido misturar tipos de divisão (flat e percentage) na mesma captura.';
    header('Location: split.php?charge_id=' . $chargeId);
    exit;
}

$chosenType = reset($types);
$values = $_POST['split_value'];
$sumOfValues = array_sum($values);

if ($chosenType === 'percentage') {
    if ($sumOfValues != 100) {
        $_SESSION['flash_message_error'] = "Erro: A soma dos percentuais deve ser exatamente 100%. Soma atual: {$sumOfValues}%.";
        header('Location: split.php?charge_id=' . $chargeId);
        exit;
    }
} elseif ($chosenType === 'flat') {
    $totalAmountInCents = (int) $_POST['total_amount'];
    $sumOfValuesInCents = (int) round($sumOfValues * 100);

    if ($sumOfValuesInCents !== $totalAmountInCents) {
        $totalAmountFormatted = number_format($totalAmountInCents / 100, 2, ',', '.');
        $sumOfValuesFormatted = number_format($sumOfValues, 2, ',', '.');
        $_SESSION['flash_message_error'] = "Erro: A soma dos valores (R$ {$sumOfValuesFormatted}) deve ser exatamente igual ao valor total da transação (R$ {$totalAmountFormatted}).";
        header('Location: split.php?charge_id=' . $chargeId);
        exit;
    }
}

$charge = getChargeDetails($chargeId);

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

$requestBodyPayload = ['split' => $split_payload];
$jsonBodyForDisplay = json_encode($requestBodyPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
$endpointString = "POST " . PAGARME_API_URL . "/charges/{$chargeId}/capture";
?>

<div class="alert alert-warning text-center" role="alert">
    <h4 class="alert-heading"><i class="bi bi-exclamation-triangle-fill"></i> Ação Irreversível!</h4>
    <p class="mb-0">Confirme os detalhes abaixo.</p>
</div>
<div class="card shadow-sm mb-4">
    <div class="card-header">
        <h4 class="mb-0">Resumo da Transação</h4>
    </div>
    <div class="card-body">
        <p><strong>ID:</strong> <span class="font-monospace"><?php echo htmlspecialchars($charge->id); ?></span></p>
        <p class="h5"><strong>Valor Total: R$ <?php echo number_format($charge->amount / 100, 2, ',', '.'); ?></strong>
        </p>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">
        <h4 class="mb-0">Detalhes da Divisão (Split)</h4>
    </div>
    <div class="card-body">
        <ul class="list-group">
            <?php foreach ($_POST['split_recipient_id'] as $key => $recipientId):
                $recipientName = "ID: " . htmlspecialchars($recipientId);
                $allRecipients = getAllRecipients()->data ?? [];
                foreach ($allRecipients as $r) {
                    if ($r->id == $recipientId) {
                        $recipientName = htmlspecialchars($r->name);
                        break;
                    }
                }
                ?>
                <li class="list-group-item">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong>Recebedor:</strong> <?php echo $recipientName; ?><br>
                            <small class="text-muted">
                                Resp. Chargeback:
                                <strong><?php echo (isset($_POST['split_liable'][$key]) && $_POST['split_liable'][$key] === 'true') ? 'Sim' : 'Não'; ?></strong>
                                |
                                Cobrar Taxa:
                                <strong><?php echo (isset($_POST['split_charge_fee'][$key]) && $_POST['split_charge_fee'][$key] === 'true') ? 'Sim' : 'Não'; ?></strong>
                                |
                                Resp. Taxa Remanescente:
                                <strong><?php echo (isset($_POST['split_charge_remainder_fee'][$key]) && $_POST['split_charge_remainder_fee'][$key] === 'true') ? 'Sim' : 'Não'; ?></strong>
                            </small>
                        </div>
                        <div class="text-end">
                            <strong
                                class="h5 mb-0"><?php if ($_POST['split_type'][$key] == 'flat') {
                                    echo 'R$ ' . number_format($_POST['split_value'][$key], 2, ',', '.');
                                } else {
                                    echo htmlspecialchars($_POST['split_value'][$key]) . '%';
                                } ?></strong><br>
                            <small
                                class="text-muted"><?php echo ($_POST['split_type'][$key] == 'flat') ? 'Valor Fixo' : 'Percentual'; ?></small>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="my-4">
    <p><a class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" href="#requestDetails"><i
                class="bi bi-code-slash"></i> Ver Dados da Requisição</a></p>
    <div class="collapse" id="requestDetails">
        <div class="card card-body bg-dark text-light">
            <h5 class="text-white">Endpoint</h5>
            <pre class="text-white-50"><code><?php echo htmlspecialchars($endpointString); ?></code></pre>
            <hr class="border-secondary">
            <h5 class="text-white mt-2">Body da Requisição (JSON)</h5>
            <pre class="text-white"><code><?php echo htmlspecialchars($jsonBodyForDisplay); ?></code></pre>
        </div>
    </div>
</div>

<form action="processar-captura.php" method="POST">
    <input type="hidden" name="charge_id" value="<?php echo htmlspecialchars($chargeId); ?>">
    <?php foreach ($_POST['split_recipient_id'] as $key => $recipientId): ?>
        <input type="hidden" name="split_recipient_id[<?php echo $key; ?>]"
            value="<?php echo htmlspecialchars($recipientId); ?>">
        <input type="hidden" name="split_type[<?php echo $key; ?>]"
            value="<?php echo htmlspecialchars($_POST['split_type'][$key]); ?>">
        <input type="hidden" name="split_value[<?php echo $key; ?>]"
            value="<?php echo htmlspecialchars($_POST['split_value'][$key]); ?>">
        <input type="hidden" name="split_liable[<?php echo $key; ?>]"
            value="<?php echo htmlspecialchars($_POST['split_liable'][$key]); ?>">
        <input type="hidden" name="split_charge_fee[<?php echo $key; ?>]"
            value="<?php echo htmlspecialchars($_POST['split_charge_fee'][$key]); ?>">
        <input type="hidden" name="split_charge_remainder_fee[<?php echo $key; ?>]"
            value="<?php echo htmlspecialchars($_POST['split_charge_remainder_fee'][$key]); ?>">
    <?php endforeach; ?>
    <div class="d-flex justify-content-end align-items-center border-top pt-3"><a
            href="split.php?charge_id=<?php echo htmlspecialchars($chargeId); ?>" class="btn btn-secondary me-3">Voltar
            e Editar</a><button type="submit" class="btn btn-success"><i class="bi bi-check-circle-fill"></i> Efetivar
            Captura</button></div>
</form>

<?php require_once 'includes/footer.php'; ?>