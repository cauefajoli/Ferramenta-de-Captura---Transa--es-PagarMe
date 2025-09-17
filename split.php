<?php
session_start();
$pageTitle = 'Configurar Split de Pagamento';
require_once 'config.php';
require_once 'services/pagarme_service.php';
require_once 'includes/header.php';

if (!isset($_GET['charge_id'])) {
    $_SESSION['flash_message_error'] = "ID da cobrança não fornecido.";
    header('Location: capturar-pagamentos.php');
    exit;
}
$chargeId = $_GET['charge_id'];
$charge = getChargeDetails($chargeId);
$recipientsResponse = getAllRecipients();
$recipients = $recipientsResponse->data ?? [];
if (!$charge) {
    die("Não foi possível carregar os dados da cobrança.");
}
?>

<?php if (isset($_SESSION['flash_message_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><i
            class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $_SESSION['flash_message_error']; ?><button
            type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php unset($_SESSION['flash_message_error']); ?>
<?php endif; ?>
<div class="card shadow-sm mb-4">
    <div class="card-header">
        <h4 class="mb-0">Resumo da Transação</h4>
    </div>
    <div class="card-body">
        <p class="mb-1"><strong>ID:</strong> <span
                class="font-monospace"><?php echo htmlspecialchars($charge->id); ?></span></p>
        <p class="mb-1"><strong>Cliente:</strong> <?php echo htmlspecialchars($charge->customer->name); ?></p>
        <p class="mb-1"><strong>Data da Transação:</strong>
            <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($charge->created_at))); ?></p>
        <p class="h5 mt-2 mb-0"><strong>Valor Total a Capturar: R$
                <?php echo number_format($charge->amount / 100, 2, ',', '.'); ?></strong></p>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">
        <h4 class="mb-0">Configurar Divisão (Split)</h4>
    </div>
    <div class="card-body">
        <form action="confirmar-split.php" method="POST" id="split-form">
            <input type="hidden" name="charge_id" value="<?php echo htmlspecialchars($charge->id); ?>">
            <input type="hidden" name="total_amount" id="total_amount_cents" value="<?php echo $charge->amount; ?>">
            <div id="recipients-container"></div>
            <button type="button" id="add-recipient" class="btn btn-success mt-3"><i class="bi bi-plus-circle"></i>
                Adicionar Recebedor</button>
            <hr>
            <div class="mb-3"><label class="form-label fw-bold">Opção de Taxa Remanescente</label>
                <div class="form-check"><input type="hidden" name="charge_remainder_fee" value="false"><input
                        class="form-check-input" type="checkbox" name="charge_remainder_fee" value="true"
                        id="charge_remainder_fee"><label class="form-check-label" for="charge_remainder_fee">Cobrar taxa
                        Pagar.me do recebedor principal (dono da loja) sobre o valor restante.</label></div>
            </div>
            <div class="d-flex justify-content-end border-top pt-3">
                <button type="submit" class="btn btn-primary">Conferir Captura <i
                        class="bi bi-arrow-right-circle"></i></button>
            </div>
        </form>
    </div>
</div>

<div id="recipient-template" style="display: none;">
    <div class="recipient-row row align-items-center mb-3 border p-3 rounded bg-light">
        <div class="col-md-4"><label class="form-label fw-bold">Recebedor</label><select
                name="split_recipient_id[ROW_INDEX]" class="form-select" required>
                <option value="" disabled selected>Selecione...</option><?php foreach ($recipients as $recipient): ?>
                    <option value="<?php echo htmlspecialchars($recipient->id); ?>">
                        <?php echo htmlspecialchars($recipient->name); ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-md-2"><label class="form-label fw-bold">Tipo</label><select name="split_type[ROW_INDEX]"
                class="form-select split-type-selector" required>
                <option value="percentage">Percentual (%)</option>
                <option value="flat">Fixo (R$)</option>
            </select></div>
        <div class="col-md-2"><label class="form-label fw-bold">Valor</label><input type="number"
                name="split_value[ROW_INDEX]" class="form-control split-value-input" step="0.01" required
                placeholder="Ex: 10.50"></div>
        <div class="col-md-3"><label class="form-label fw-bold">Opções</label>
            <div class="form-check"><input type="hidden" name="split_liable[ROW_INDEX]" value="false"><input
                    class="form-check-input" type="checkbox" name="split_liable[ROW_INDEX]" value="true"><label
                    class="form-check-label">Responsável p/ Chargeback</label></div>
            <div class="form-check"><input type="hidden" name="split_charge_fee[ROW_INDEX]" value="false"><input
                    class="form-check-input" type="checkbox" name="split_charge_fee[ROW_INDEX]" value="true"><label
                    class="form-check-label">Cobrar Taxa de Processamento</label></div>
            <div class="form-check"><input type="hidden" name="split_charge_remainder_fee[ROW_INDEX]"
                    value="false"><input class="form-check-input" type="checkbox"
                    name="split_charge_remainder_fee[ROW_INDEX]" value="true"><label
                    class="form-check-label">Responsável p/ Taxa Remanescente</label></div>
        </div>
        <div class="col-md-1 text-end"><label class="form-label d-block">&nbsp;</label><button type="button"
                class="btn btn-danger remove-recipient" title="Remover Recebedor"><i class="bi bi-trash"></i></button>
        </div>
    </div>
</div>

<div class="modal fade" id="validationModal" tabindex="-1" aria-labelledby="validationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="validationModalLabel"><i class="bi bi-exclamation-triangle-fill"></i> Erro
                    de Validação</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="modal-error-message"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const splitForm = document.getElementById('split-form');
        const addBtn = document.getElementById('add-recipient');
        const container = document.getElementById('recipients-container');
        const template = document.getElementById('recipient-template');

        const validationModalElement = document.getElementById('validationModal');
        const validationModal = new bootstrap.Modal(validationModalElement);
        const modalErrorMessage = document.getElementById('modal-error-message');

        function showErrorModal(message) {
            modalErrorMessage.textContent = message;
            validationModal.show();
        }

        addBtn.addEventListener('click', function () { const rowIndex = Date.now(); let templateHtml = template.innerHTML.replace(/ROW_INDEX/g, rowIndex); const newRow = document.createElement('div'); newRow.innerHTML = templateHtml; container.appendChild(newRow.firstElementChild); });
        container.addEventListener('click', function (e) { if (e.target && e.target.closest('.remove-recipient')) { e.target.closest('.recipient-row').remove(); } });

        splitForm.addEventListener('submit', function (event) {
            const recipientRows = container.querySelectorAll('.recipient-row');

            if (recipientRows.length === 0) {
                event.preventDefault();
                showErrorModal('Você deve adicionar pelo menos um recebedor para continuar.');
                return;
            }

            const types = [];
            const values = [];
            recipientRows.forEach(row => {
                types.push(row.querySelector('.split-type-selector').value);
                values.push(parseFloat(row.querySelector('.split-value-input').value) || 0);
            });

            const firstType = types[0];
            const allTypesAreSame = types.every(type => type === firstType);
            if (!allTypesAreSame) {
                event.preventDefault();
                showErrorModal('Erro: Não é permitido misturar tipos de divisão (flat e percentage). Todos os splits devem ser do mesmo tipo.');
                return;
            }

            const sumOfValues = values.reduce((total, currentValue) => total + currentValue, 0);

            if (firstType === 'percentage') {
                if (sumOfValues !== 100) {
                    event.preventDefault();
                    showErrorModal(`Erro: A soma dos percentuais deve ser exatamente 100%. Soma atual: ${sumOfValues}%.`);
                    return;
                }
            } else if (firstType === 'flat') {
                const totalAmountCents = parseInt(document.getElementById('total_amount_cents').value, 10);
                const sumOfValuesCents = Math.round(sumOfValues * 100);

                if (sumOfValuesCents !== totalAmountCents) {
                    const totalAmountFormatted = (totalAmountCents / 100).toFixed(2).replace('.', ',');
                    const sumOfValuesFormatted = sumOfValues.toFixed(2).replace('.', ',');
                    event.preventDefault();
                    showErrorModal(`Erro: A soma dos valores (R$ ${sumOfValuesFormatted}) deve ser exatamente igual ao valor total da transação (R$ ${totalAmountFormatted}).`);
                    return;
                }
            }
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>