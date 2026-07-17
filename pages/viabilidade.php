<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarNivel(['admin', 'funcionario']);

$titulo_pagina = 'Análise de Viabilidade – OrcaSystem';
$msg = '';

$id  = intval($_GET['id'] ?? 0);
$orc = null;
$via = null;

if ($id) {
    $orc = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT o.*, c.nome as cli_nome
         FROM orcamentos o JOIN clientes c ON c.id=o.cliente_id
         WHERE o.id=$id LIMIT 1"
    ));
    if ($orc) {
        $via = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM viabilidade WHERE orcamento_id=$id LIMIT 1"));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid    = intval($_POST['orcamento_id'] ?? 0);
    $custo  = floatval(str_replace(',', '.', $_POST['custo_estimado'] ?? 0));
    $margem = floatval(str_replace(',', '.', $_POST['margem_lucro']   ?? 0));
    $prazo  = intval($_POST['prazo_execucao'] ?? 0);
    $risco  = $_POST['nivel_risco']    ?? 'baixo';
    $rec    = $_POST['recomendacao']   ?? 'analisar';
    $res    = mysqli_real_escape_string($conn, trim($_POST['recursos_necessarios'] ?? ''));
    $obs    = mysqli_real_escape_string($conn, trim($_POST['observacoes'] ?? ''));
    $uid    = intval($_SESSION['usuario_id']);

    $existe = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id FROM viabilidade WHERE orcamento_id=$oid LIMIT 1"));

    if ($existe) {
        mysqli_query($conn, "UPDATE viabilidade SET custo_estimado=$custo, margem_lucro=$margem,
            prazo_execucao=$prazo, nivel_risco='$risco', recomendacao='$rec',
            recursos_necessarios='$res', observacoes='$obs', usuario_id=$uid
            WHERE orcamento_id=$oid");
    } else {
        mysqli_query($conn, "INSERT INTO viabilidade
            (orcamento_id, custo_estimado, margem_lucro, prazo_execucao,
             nivel_risco, recomendacao, recursos_necessarios, observacoes, usuario_id)
            VALUES ($oid,$custo,$margem,$prazo,'$risco','$rec','$res','$obs',$uid)");
    }

    registrarHistorico($conn, 'viabilidade', $oid, 'editar', "Viabilidade analisada para orçamento ID $oid");
    $msg = '<div class="alert alert-success">Análise de viabilidade guardada com sucesso.</div>';

    // Recarregar
    $via = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM viabilidade WHERE orcamento_id=$oid LIMIT 1"));
}

// Lista de orçamentos sem viabilidade para dropdown
$todos_orc = mysqli_query($conn,
    "SELECT o.id, o.numero, o.titulo, c.nome as cli_nome
     FROM orcamentos o JOIN clientes c ON c.id=o.cliente_id
     ORDER BY o.criado_em DESC"
);

include '../includes/header.php';
?>

<div class="page-header">
    <h2><i class="bi bi-graph-up-arrow me-2"></i>Análise de Viabilidade</h2>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="dashboard.php" class="text-muted text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item active" style="font-size:13px">Viabilidade</li>
        </ol>
    </nav>
</div>

<?= $msg ?>

<!-- Selecionar orçamento -->
<div class="card mb-4">
    <div class="card-header py-3">Selecionar Orçamento para Análise</div>
    <div class="card-body">
        <form method="GET" class="d-flex gap-2 align-items-end">
            <div class="flex-grow-1">
                <label class="form-label">Orçamento</label>
                <select name="id" class="form-select" required>
                    <option value="">Seleccione um orçamento...</option>
                    <?php while ($o = mysqli_fetch_assoc($todos_orc)): ?>
                    <option value="<?= $o['id'] ?>" <?= $id == $o['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($o['numero'] . ' – ' . $o['cli_nome'] . ($o['titulo'] ? ' – '.$o['titulo'] : '')) ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Analisar</button>
        </form>
    </div>
</div>

<?php if ($orc): ?>

<!-- Info do orçamento -->
<div class="alert alert-light border mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <strong><?= htmlspecialchars($orc['numero']) ?></strong> —
            <?= htmlspecialchars($orc['cli_nome']) ?>
            <?php if ($orc['titulo']): ?> | <?= htmlspecialchars($orc['titulo']) ?><?php endif; ?>
        </div>
        <div class="col-md-2 text-md-center">
            <?= statusBadge($orc['status']) ?>
        </div>
        <div class="col-md-2 text-md-end fw-bold">
            <?= formatarMoeda($orc['total']) ?>
        </div>
    </div>
</div>

<form method="POST">
    <input type="hidden" name="orcamento_id" value="<?= $orc['id'] ?>">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header py-3">Dados da Análise</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Custo Estimado (AOA)</label>
                            <input type="number" name="custo_estimado" class="form-control" step="0.01" min="0"
                                   value="<?= $via['custo_estimado'] ?? '0' ?>" id="custo">
                            <div class="form-text">Custo total previsto de execução</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Margem de Lucro (%)</label>
                            <input type="number" name="margem_lucro" class="form-control" step="0.01" min="0" max="100"
                                   value="<?= $via['margem_lucro'] ?? '0' ?>" id="margem">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Prazo de Execução (dias)</label>
                            <input type="number" name="prazo_execucao" class="form-control" min="0"
                                   value="<?= $via['prazo_execucao'] ?? '0' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nível de Risco</label>
                            <select name="nivel_risco" class="form-select">
                                <option value="baixo"  <?= ($via['nivel_risco'] ?? '') == 'baixo'  ? 'selected' : '' ?>>🟢 Baixo</option>
                                <option value="medio"  <?= ($via['nivel_risco'] ?? '') == 'medio'  ? 'selected' : '' ?>>🟡 Médio</option>
                                <option value="alto"   <?= ($via['nivel_risco'] ?? '') == 'alto'   ? 'selected' : '' ?>>🔴 Alto</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Recomendação</label>
                            <select name="recomendacao" class="form-select">
                                <option value="viavel"   <?= ($via['recomendacao'] ?? '') == 'viavel'   ? 'selected' : '' ?>>✅ Viável</option>
                                <option value="analisar" <?= ($via['recomendacao'] ?? 'analisar') == 'analisar' ? 'selected' : '' ?>>⏳ Analisar</option>
                                <option value="inviavel" <?= ($via['recomendacao'] ?? '') == 'inviavel' ? 'selected' : '' ?>>❌ Inviável</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Recursos Necessários</label>
                            <textarea name="recursos_necessarios" class="form-control" rows="3"
                                      placeholder="Ex: 2 programadores, 1 designer, servidor VPS..."><?= htmlspecialchars($via['recursos_necessarios'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Observações / Justificação</label>
                            <textarea name="observacoes" class="form-control" rows="3"><?= htmlspecialchars($via['observacoes'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i>Guardar Análise
                        </button>
                        <a href="ver_orcamento.php?id=<?= $orc['id'] ?>" class="btn btn-outline-secondary ms-2">
                            Ver Orçamento
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Painel de cálculo -->
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header py-3">Cálculo Automático</div>
                <div class="card-body">
                    <div class="p-3 rounded mb-3" style="background:#f5f6fa">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Valor do Orçamento</span>
                            <strong><?= formatarMoeda($orc['total']) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Custo Estimado</span>
                            <span id="show-custo">AOA 0,00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Lucro Bruto</span>
                            <span id="show-lucro" class="fw-bold"></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Margem Real</span>
                            <span id="show-margem-real" class="fw-bold"></span>
                        </div>
                    </div>

                    <?php if ($via): ?>
                    <div class="p-3 rounded border <?=
                        $via['recomendacao'] === 'viavel'   ? 'border-success bg-success bg-opacity-10' :
                       ($via['recomendacao'] === 'inviavel' ? 'border-danger bg-danger bg-opacity-10' :
                        'border-warning bg-warning bg-opacity-10') ?>">
                        <p class="mb-1 fw-semibold">Última análise</p>
                        <p class="mb-1" style="font-size:13px">
                            Risco: <strong><?= ucfirst($via['nivel_risco']) ?></strong> |
                            Prazo: <strong><?= $via['prazo_execucao'] ?> dias</strong>
                        </p>
                        <p class="mb-0" style="font-size:13px">
                            Recomendação:
                            <strong><?= ['viavel'=>'✅ Viável','analisar'=>'⏳ Analisar','inviavel'=>'❌ Inviável'][$via['recomendacao']] ?></strong>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
const valorOrc = <?= floatval($orc['total']) ?>;
function fmt(v) {
    return 'AOA ' + parseFloat(v||0).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2});
}
function recalc() {
    const custo  = parseFloat(document.getElementById('custo').value)  || 0;
    const lucro  = valorOrc - custo;
    const margem = valorOrc > 0 ? (lucro / valorOrc * 100) : 0;
    document.getElementById('show-custo').textContent        = fmt(custo);
    document.getElementById('show-lucro').textContent        = fmt(lucro);
    document.getElementById('show-lucro').style.color        = lucro >= 0 ? '#0f5132' : '#842029';
    document.getElementById('show-margem-real').textContent  = margem.toFixed(1) + '%';
    document.getElementById('show-margem-real').style.color  = margem >= 20 ? '#0f5132' : (margem >= 0 ? '#856404' : '#842029');
}
document.getElementById('custo').addEventListener('input', recalc);
recalc();
</script>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
