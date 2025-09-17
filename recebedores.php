<?php
$pageTitle = 'Recebedores';
require_once 'config.php';
require_once 'services/pagarme_service.php';
require_once 'includes/header.php';

$recipientsResponse = getAllRecipients();
$recipients = $recipientsResponse->data ?? [];
?>

<div class="d-flex align-items-center mb-4">
    <h1 class="me-3"><?php echo $pageTitle; ?></h1>
    <span class="badge bg-success fs-5"><?php echo count($recipients); ?></span>
</div>

<?php if (!empty($recipients)): ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID do Recebedor</th>
                            <th>Nome</th>
                            <th>Tipo</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recipients as $recipient): ?>
                            <tr>
                                <td class="font-monospace"><?php echo htmlspecialchars($recipient->id); ?></td>
                                <td><?php echo htmlspecialchars($recipient->name); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($recipient->type)); ?></td>
                                <td><span
                                        class="badge bg-<?php echo ($recipient->status == 'active') ? 'success' : 'secondary'; ?>"><?php echo htmlspecialchars(ucfirst($recipient->status)); ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-warning text-center" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        Nenhum recebedor encontrado.
    </div>
<?php endif; ?>


<?php
require_once 'includes/footer.php';
?>