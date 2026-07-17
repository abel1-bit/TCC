<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarNivel(['cliente']);

$titulo_pagina = 'Meus Orçamentos – OrcaSystem';

$uid = intval($_SESSION['usuario_id']);
$cliente = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT id FROM clientes WHERE usuario_id=$uid LIMIT 1"
));

$orcamentos = null;
if ($cliente) {
    $cli_id = intval($cliente['id']);
    $status = mysqli_real_escape_string($conn, trim($_GET['status'] ?? ''));
    $where  = "WHERE o.cliente_id=$cli_id";
    if ($status) $where .= " AND o.status='$status'";
    $orcamentos = mysqli_query($conn,
        "SELECT o.* FROM orcamentos o $where ORDER BY o.criado_em DESC"
    );
}

include '../includes/header.php';
?>

<div class="page-header d-flex align-items-start justify-content-between">
    <div>
        <h2><i class="bi bi-file-earmark-text me-2"></i>Meus Orçamentos</h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php" class="text-muted text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" style="font-size:13px">Meus Orçamentos</li>
            </ol>
        </nav>
    </div>
    <a href="solicitar_orcamento.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Novo Pedido
    </a>
</div>

<!-- Filtros rápidos -->
<div class="d-flex gap-2 mb-4 flex-wrap">
    <?php
    $filtros = ['' => 'Todos', 'rascunho' => 'Rascunho', 'enviado' => 'Enviado',
                'aprovado' => 'Aprovado', 'recusado' => 'Recusado', 'cancelado' => 'Cancelado'];
    $status_sel = $_GET['status'] ?? '';
    foreach ($filtros as $val => $label):
        $active = $status_sel === $val ? 'btn-primary' : 'btn-outline-secondary';
    ?>
    <a href="?status=<?= $val ?>" class="btn btn-sm <?= $active ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$cliente || !$orcamentos): ?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-file-earmark-x" style="font-size:48px;color:#dee2e6"></i>
        <p class="mt-3 text-muted">Ainda não tem orçamentos.<br>Faça já o seu primeiro pedido!</p>
        <a href="solicitar_orcamento.php" class="btn btn-primary mt-2">
            <i class="bi bi-plus-lg me-1"></i>Solicitar Orçamento
        </a>
    </div>
</div>
<?php else: ?>

<div class="row g-3">
<?php
$total = 0;
while ($o = mysqli_fetch_assoc($orcamentos)):
    $total++;
    $vencido = $o['validade'] && $o['validade'] < date('Y-m-d') && !in_array($o['status'], ['aprovado','cancelado','recusado']);
?>
<div class="col-md-6 col-xl-4">
    <div class="card h-100 <?= $vencido ? 'border-danger' : '' ?>">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="fw-bold" style="color:#e94560"><?= htmlspecialchars($o['numero']) ?></span>
                <?= statusBadge($o['status']) ?>
            </div>
            <h6 class="mb-1"><?= htmlspecialchars($o['titulo'] ?: '(sem título)') ?></h6>
            <?php if ($vencido): ?>
            <div class="badge bg-danger mb-2">Prazo expirado</div>
            <?php endif; ?>
            <div class="mt-2 mb-3" style="font-size:13px;color:#7a8a9a">
                <?php if ($o['validade']): ?>
                <div><i class="bi bi-calendar3 me-1"></i>Válido até <?= date('d/m/Y', strtotime($o['validade'])) ?></div>
                <?php endif; ?>
                <div><i class="bi bi-clock me-1"></i>Criado em <?= date('d/m/Y', strtotime($o['criado_em'])) ?></div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <span class="fw-bold" style="font-size:16px"><?= formatarMoeda($o['total']) ?></span>
                <a href="ver_orcamento.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-eye me-1"></i>Ver detalhes
                </a>
            </div>
        </div>
        <?php if ($o['status'] === 'enviado'): ?>
        <div class="card-footer bg-transparent py-2 d-flex gap-2">
            <a href="ver_orcamento.php?id=<?= $o['id'] ?>&mudar_status=aprovado"
               class="btn btn-sm btn-success w-50"
               onclick="return confirm('Aprovar este orçamento?')">
                <i class="bi bi-check-lg me-1"></i>Aprovar
            </a>
            <a href="ver_orcamento.php?id=<?= $o['id'] ?>&mudar_status=recusado"
               class="btn btn-sm btn-outline-danger w-50"
               onclick="return confirm('Recusar este orçamento?')">
                <i class="bi bi-x-lg me-1"></i>Recusar
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endwhile; ?>

<?php if ($total === 0): ?>
<div class="col-12">
    <div class="card">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-search" style="font-size:36px;color:#dee2e6"></i>
            <p class="mt-3">Nenhum orçamento encontrado com este filtro.</p>
        </div>
    </div>
</div>
<?php endif; ?>
</div>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
