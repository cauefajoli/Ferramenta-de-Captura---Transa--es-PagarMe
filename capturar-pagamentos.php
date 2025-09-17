<?php
session_start();

$pageTitle = 'Capturar Pagamentos';
require_once 'config.php';
require_once 'services/pagarme_service.php';
require_once 'includes/header.php';

function getStatusInfo($status) {
    $statusMap = [
        'authorized_pending_capture' => ['description' => 'Autorizada pendente de captura', 'class' => 'warning text-dark'],
        'captured' => ['description' => 'Capturada', 'class' => 'success'],
        'failed' => ['description' => 'Falha', 'class' => 'danger'],
    ];

    if (isset($statusMap[$status])) {
        return $statusMap[$status];
    }
    return ['description' => ucfirst(str_replace('_', ' ', $status)), 'class' => 'secondary'];
}

$chargesResponse = getPendingCharges();
$chargesToCapture = [];
if ($chargesResponse && isset($chargesResponse->data)) {
    foreach ($chargesResponse->data as $charge) {
        if (isset($charge->last_transaction) && $charge->last_transaction->status === 'authorized_pending_capture') {
            $chargesToCapture[] = $charge;
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="mb-0"><?php echo $pageTitle; ?></h1>
    <span class="badge bg-primary rounded-pill fs-6"><?php echo count($chargesToCapture); ?> pendentes</span>
</div>

<?php if (isset($_SESSION['flash_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?php echo $_SESSION['flash_message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['flash_message']); ?>
<?php elseif (isset($_SESSION['flash_message_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?php echo $_SESSION['flash_message_error']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['flash_message_error']); ?>
<?php endif; ?>


<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th scope="col">ID da Cobrança</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Data</th> <th scope="col">Bandeira</th>
                        <th scope="col">Valor</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-center">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($chargesToCapture)): ?>
                        <?php foreach ($chargesToCapture as $charge): ?>
                            <tr>
                                <td class="font-monospace"><?php echo htmlspecialchars($charge->id); ?></td>
                                <td><?php echo htmlspecialchars($charge->customer->name); ?></td>
                                <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($charge->created_at))); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($charge->last_transaction->card->brand ?? 'N/A')); ?></td>
                                <td>R$ <?php echo number_format($charge->amount / 100, 2, ',', '.'); ?></td>
                                <td>
                                    <?php
                                        $statusInfo = getStatusInfo($charge->last_transaction->status);
                                    ?>
                                    <span class="badge bg-<?php echo $statusInfo['class']; ?>">
                                        <?php echo htmlspecialchars($statusInfo['description']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="split.php?charge_id=<?php echo htmlspecialchars($charge->id); ?>" class="btn btn-sm btn-brand">
                                        <i class="bi bi-diagram-3-fill me-1"></i> Configurar Captura
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center p-4"> <p class="mb-0"><i class="bi bi-check2-circle fs-4 text-success"></i></p>
                                <p class="mb-0 text-muted">Nenhuma transação pendente de captura no momento.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>