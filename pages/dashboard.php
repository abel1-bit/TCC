<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarLogin();

$titulo_pagina = 'Dashboard – OrcaSystem';
$nivel = getNivel();
$uid   = intval($_SESSION['usuario_id']);

// ══════════════════════════════════════
// ADMIN
// ══════════════════════════════════════
if ($nivel === 'admin') {
    $total_orc      = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos"))['t']);
    $aprovados      = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE status='aprovado'"))['t']);
    $enviados       = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE status='enviado'"))['t']);
    $rascunhos      = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE status='rascunho'"))['t']);
    $recusados      = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE status='recusado'"))['t']);
    $total_clientes = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM clientes WHERE status='ativo'"))['t']);
    $total_users    = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM usuarios WHERE status='ativo'"))['t']);
    $total_servicos = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM servicos WHERE status='ativo'"))['t']);
    $receita        = floatval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total),0) as t FROM orcamentos WHERE status='aprovado'"))['t']);
    $receita_mes    = floatval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total),0) as t FROM orcamentos WHERE status='aprovado' AND MONTH(criado_em)=MONTH(NOW()) AND YEAR(criado_em)=YEAR(NOW())"))['t']);

    $ultimos     = queryToArray(mysqli_query($conn, "SELECT o.*, c.nome as cli FROM orcamentos o JOIN clientes c ON c.id=o.cliente_id ORDER BY o.criado_em DESC LIMIT 6"));
    $top_clientes= queryToArray(mysqli_query($conn, "SELECT c.nome, COUNT(o.id) as qtd, COALESCE(SUM(o.total),0) as total FROM orcamentos o JOIN clientes c ON c.id=o.cliente_id WHERE o.status='aprovado' GROUP BY c.id ORDER BY total DESC LIMIT 5"));
    $por_status  = queryToArray(mysqli_query($conn, "SELECT status, COUNT(*) as qtd FROM orcamentos GROUP BY status"));

    include '../includes/header.php';
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h2><i class="bi bi-speedometer2 me-2"></i>Painel do Administrador</h2>
        <p class="text-muted mb-0" style="font-size:13px">Visão geral completa do sistema</p>
    </div>
    <span class="badge bg-danger px-3 py-2" style="font-size:13px">Administrador</span>
</div>

<!-- Estatísticas principais -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="stat-label">Receita Total</div>
                <div class="stat-icon" style="background:#d1fae5;color:#065f46"><i class="bi bi-cash-coin"></i></div>
            </div>
            <div class="stat-value" style="font-size:18px"><?= formatarMoeda($receita) ?></div>
            <div style="font-size:12px;color:#7a8a9a;margin-top:4px">Este mês: <?= formatarMoeda($receita_mes) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="stat-label">Total Orçamentos</div>
                <div class="stat-icon" style="background:#fff3cd;color:#856404"><i class="bi bi-file-earmark-text"></i></div>
            </div>
            <div class="stat-value"><?= $total_orc ?></div>
            <div style="font-size:12px;color:#7a8a9a;margin-top:4px"><?= $aprovados ?> aprovados · <?= $enviados ?> pendentes</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="stat-label">Clientes Activos</div>
                <div class="stat-icon" style="background:#cfe2ff;color:#084298"><i class="bi bi-people"></i></div>
            </div>
            <div class="stat-value"><?= $total_clientes ?></div>
            <div style="font-size:12px;color:#7a8a9a;margin-top:4px"><?= $total_users ?> utilizadores no sistema</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="stat-label">Serviços</div>
                <div class="stat-icon" style="background:#f3e8ff;color:#6b21a8"><i class="bi bi-box-seam"></i></div>
            </div>
            <div class="stat-value"><?= $total_servicos ?></div>
            <div style="font-size:12px;color:#7a8a9a;margin-top:4px"><?= $recusados ?> orçamentos recusados</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Últimos orçamentos -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center py-3">
                <span><i class="bi bi-clock-history me-2"></i>Últimos Orçamentos</span>
                <a href="orcamentos.php" class="btn btn-sm btn-outline-primary">Ver todos</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Número</th><th>Cliente</th><th>Total</th><th>Status</th><th>Data</th><th></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($ultimos as $o): ?>
                        <tr>
                            <td><strong style="color:#e94560"><?= htmlspecialchars($o['numero']) ?></strong></td>
                            <td><?= htmlspecialchars($o['cli']) ?></td>
                            <td><?= formatarMoeda($o['total']) ?></td>
                            <td><?= statusBadge($o['status']) ?></td>
                            <td><?= date('d/m/Y', strtotime($o['criado_em'])) ?></td>
                            <td><a href="ver_orcamento.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($ultimos)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Nenhum orçamento ainda.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Lateral: status + top clientes -->
    <div class="col-lg-4">
        <!-- Por status -->
        <div class="card mb-3">
            <div class="card-header py-3"><i class="bi bi-pie-chart me-2"></i>Por Estado</div>
            <div class="card-body p-0">
                <?php foreach ($por_status as $s): ?>
                <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
                    <?= statusBadge($s['status']) ?>
                    <strong><?= $s['qtd'] ?></strong>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <!-- Top clientes -->
        <div class="card">
            <div class="card-header py-3"><i class="bi bi-trophy me-2"></i>Top Clientes</div>
            <div class="card-body p-0">
                <?php foreach ($top_clientes as $i => $c): ?>
                <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom">
                    <span class="badge bg-secondary"><?= $i+1 ?></span>
                    <div class="flex-grow-1 overflow-hidden">
                        <div style="font-size:13px;font-weight:500" class="text-truncate"><?= htmlspecialchars($c['nome']) ?></div>
                        <div style="font-size:11px;color:#7a8a9a"><?= formatarMoeda($c['total']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($top_clientes)): ?>
                <p class="text-muted text-center py-3 mb-0" style="font-size:13px">Sem dados ainda.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Atalhos rápidos -->
<div class="card">
    <div class="card-header py-3"><i class="bi bi-lightning me-2"></i>Acções Rápidas</div>
    <div class="card-body d-flex flex-wrap gap-2">
        <a href="novo_orcamento.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Novo Orçamento</a>
        <a href="clientes.php" class="btn btn-outline-secondary"><i class="bi bi-person-plus me-1"></i>Novo Cliente</a>
        <a href="usuarios.php" class="btn btn-outline-secondary"><i class="bi bi-person-badge me-1"></i>Gerir Utilizadores</a>
        <a href="relatorios.php" class="btn btn-outline-secondary"><i class="bi bi-bar-chart me-1"></i>Relatórios</a>
        <a href="exportar_csv.php?tipo=orcamentos" class="btn btn-outline-secondary"><i class="bi bi-download me-1"></i>Exportar CSV</a>
    </div>
</div>

<?php
}

// ══════════════════════════════════════
// FUNCIONÁRIO
// ══════════════════════════════════════
elseif ($nivel === 'funcionario') {
    $meus_orc    = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE usuario_id=$uid"))['t']);
    $aprovados   = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE usuario_id=$uid AND status='aprovado'"))['t']);
    $enviados    = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE usuario_id=$uid AND status='enviado'"))['t']);
    $rascunhos   = intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE usuario_id=$uid AND status='rascunho'"))['t']);
    $minha_receita = floatval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total),0) as t FROM orcamentos WHERE usuario_id=$uid AND status='aprovado'"))['t']);

    $meus_ultimos = queryToArray(mysqli_query($conn,
        "SELECT o.*, c.nome as cli FROM orcamentos o
         JOIN clientes c ON c.id=o.cliente_id
         WHERE o.usuario_id=$uid ORDER BY o.criado_em DESC LIMIT 8"));

    $pendentes_resposta = queryToArray(mysqli_query($conn,
        "SELECT o.*, c.nome as cli FROM orcamentos o
         JOIN clientes c ON c.id=o.cliente_id
         WHERE o.status='enviado' ORDER BY o.criado_em ASC LIMIT 5"));

    include '../includes/header.php';
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h2><i class="bi bi-person-workspace me-2"></i>Olá, <?= htmlspecialchars(getNomeUsuario()) ?>!</h2>
        <p class="text-muted mb-0" style="font-size:13px">Área de trabalho do funcionário</p>
    </div>
    <span class="badge bg-info px-3 py-2" style="font-size:13px">Funcionário</span>
</div>

<!-- Estatísticas do funcionário -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="stat-label">Meus Orçamentos</div>
                <div class="stat-icon" style="background:#fff3cd;color:#856404"><i class="bi bi-file-earmark-text"></i></div>
            </div>
            <div class="stat-value"><?= $meus_orc ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="stat-label">Aprovados</div>
                <div class="stat-icon" style="background:#d1e7dd;color:#0f5132"><i class="bi bi-check-circle"></i></div>
            </div>
            <div class="stat-value"><?= $aprovados ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="stat-label">A aguardar resposta</div>
                <div class="stat-icon" style="background:#cfe2ff;color:#084298"><i class="bi bi-hourglass-split"></i></div>
            </div>
            <div class="stat-value"><?= $enviados ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="stat-label">Receita Gerada</div>
                <div class="stat-icon" style="background:#d1fae5;color:#065f46"><i class="bi bi-cash"></i></div>
            </div>
            <div class="stat-value" style="font-size:17px"><?= formatarMoeda($minha_receita) ?></div>
        </div>
    </div>
</div>

<!-- Alertas: orçamentos enviados à espera de resposta -->
<?php if (!empty($pendentes_resposta)): ?>
<div class="card mb-4 border-warning">
    <div class="card-header py-3" style="background:#fffbeb;border-bottom:1px solid #fde68a">
        <i class="bi bi-exclamation-triangle text-warning me-2"></i>
        <strong><?= count($pendentes_resposta) ?> orçamento(s) enviado(s) aguardam resposta do cliente</strong>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Número</th><th>Cliente</th><th>Total</th><th>Enviado em</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($pendentes_resposta as $o): ?>
                <tr>
                    <td><strong style="color:#e94560"><?= htmlspecialchars($o['numero']) ?></strong></td>
                    <td><?= htmlspecialchars($o['cli']) ?></td>
                    <td><?= formatarMoeda($o['total']) ?></td>
                    <td><?= date('d/m/Y', strtotime($o['criado_em'])) ?></td>
                    <td><a href="ver_orcamento.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-warning">Ver</a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Meus últimos orçamentos -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-3">
                <span><i class="bi bi-file-earmark-text me-2"></i>Meus Últimos Orçamentos</span>
                <a href="orcamentos.php" class="btn btn-sm btn-outline-primary">Ver todos</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Número</th><th>Cliente</th><th>Total</th><th>Status</th><th>Data</th><th></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($meus_ultimos as $o): ?>
                        <tr>
                            <td><strong style="color:#e94560"><?= htmlspecialchars($o['numero']) ?></strong></td>
                            <td><?= htmlspecialchars($o['cli']) ?></td>
                            <td><?= formatarMoeda($o['total']) ?></td>
                            <td><?= statusBadge($o['status']) ?></td>
                            <td><?= date('d/m/Y', strtotime($o['criado_em'])) ?></td>
                            <td>
                                <a href="ver_orcamento.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($meus_ultimos)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Ainda não criou nenhum orçamento.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Acções rápidas + resumo -->
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header py-3"><i class="bi bi-lightning me-2"></i>Acções Rápidas</div>
            <div class="card-body d-flex flex-column gap-2">
                <a href="novo_orcamento.php" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Novo Orçamento</a>
                <a href="clientes.php" class="btn btn-outline-secondary w-100"><i class="bi bi-people me-1"></i>Ver Clientes</a>
                <a href="servicos.php" class="btn btn-outline-secondary w-100"><i class="bi bi-box-seam me-1"></i>Ver Serviços</a>
                <a href="viabilidade.php" class="btn btn-outline-secondary w-100"><i class="bi bi-graph-up-arrow me-1"></i>Análise de Viabilidade</a>
            </div>
        </div>
        <div class="card">
            <div class="card-header py-3"><i class="bi bi-bar-chart me-2"></i>Resumo</div>
            <div class="card-body">
                <?php
                $items_resumo = [
                    ['Rascunhos', $rascunhos, 'secondary'],
                    ['Enviados', $enviados, 'info'],
                    ['Aprovados', $aprovados, 'success'],
                ];
                foreach ($items_resumo as $r):
                    $pct = $meus_orc > 0 ? round($r[1]/$meus_orc*100) : 0;
                ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1" style="font-size:13px">
                        <span><?= $r[0] ?></span><span><?= $r[1] ?> (<?= $pct ?>%)</span>
                    </div>
                    <div class="progress" style="height:6px">
                        <div class="progress-bar bg-<?= $r[2] ?>" style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php
}

// ══════════════════════════════════════
// CLIENTE
// ══════════════════════════════════════
else {
    $cli = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id, nome FROM clientes WHERE usuario_id=$uid LIMIT 1"));
    $cid = $cli ? intval($cli['id']) : 0;

    $total    = $cid ? intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE cliente_id=$cid"))['t']) : 0;
    $aprovados= $cid ? intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE cliente_id=$cid AND status='aprovado'"))['t']) : 0;
    $enviados = $cid ? intval(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE cliente_id=$cid AND status='enviado'"))['t']) : 0;

    $ultimos = $cid ? queryToArray(mysqli_query($conn,
        "SELECT * FROM orcamentos WHERE cliente_id=$cid ORDER BY criado_em DESC LIMIT 5")) : [];

    $para_responder = $cid ? queryToArray(mysqli_query($conn,
        "SELECT * FROM orcamentos WHERE cliente_id=$cid AND status='enviado' ORDER BY criado_em ASC")) : [];

    include '../includes/header.php';
?>

<div class="page-header d-flex align-items-center justify-content-between">
    <div>
        <h2><i class="bi bi-person-circle me-2"></i>Olá, <?= htmlspecialchars(getNomeUsuario()) ?>!</h2>
        <p class="text-muted mb-0" style="font-size:13px">Bem-vindo à sua área pessoal</p>
    </div>
    <span class="badge bg-success px-3 py-2" style="font-size:13px">Cliente</span>
</div>

<!-- Alerta se tem orçamentos para aprovar/recusar -->
<?php if (!empty($para_responder)): ?>
<div class="alert alert-warning d-flex align-items-center gap-3 mb-4">
    <i class="bi bi-bell-fill fs-4"></i>
    <div>
        <strong>Tem <?= count($para_responder) ?> orçamento(s) a aguardar a sua resposta!</strong><br>
        <small>Por favor aprove ou recuse para que possamos avançar.</small>
    </div>
    <a href="meus_orcamentos.php?status=enviado" class="btn btn-warning btn-sm ms-auto">Ver agora</a>
</div>
<?php endif; ?>

<!-- Cards resumo -->
<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="stat-card text-center">
            <div class="stat-label mb-1">Total</div>
            <div class="stat-value"><?= $total ?></div>
            <div style="font-size:12px;color:#7a8a9a">orçamentos</div>
        </div>
    </div>
    <div class="col-4">
        <div class="stat-card text-center">
            <div class="stat-label mb-1">Aprovados</div>
            <div class="stat-value" style="color:#0f5132"><?= $aprovados ?></div>
            <div style="font-size:12px;color:#7a8a9a">por mim</div>
        </div>
    </div>
    <div class="col-4">
        <div class="stat-card text-center">
            <div class="stat-label mb-1">A aguardar</div>
            <div class="stat-value" style="color:#856404"><?= $enviados ?></div>
            <div style="font-size:12px;color:#7a8a9a">resposta minha</div>
        </div>
    </div>
</div>

<!-- Últimos orçamentos -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center py-3">
        <span><i class="bi bi-file-earmark-text me-2"></i>Meus Últimos Orçamentos</span>
        <a href="meus_orcamentos.php" class="btn btn-sm btn-outline-primary">Ver todos</a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($ultimos)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-inbox" style="font-size:40px;display:block;margin-bottom:12px;color:#dee2e6"></i>
            Ainda não tem orçamentos.<br>Solicite o seu primeiro abaixo!
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Número</th><th>Título</th><th>Total</th><th>Status</th><th>Data</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($ultimos as $o): ?>
                <tr>
                    <td><strong style="color:#e94560"><?= htmlspecialchars($o['numero']) ?></strong></td>
                    <td><?= htmlspecialchars($o['titulo'] ?: '—') ?></td>
                    <td><?= formatarMoeda($o['total']) ?></td>
                    <td><?= statusBadge($o['status']) ?></td>
                    <td><?= date('d/m/Y', strtotime($o['criado_em'])) ?></td>
                    <td>
                        <a href="ver_orcamento.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-eye"></i>
                        </a>
                        <?php if ($o['status'] === 'enviado'): ?>
                        <a href="ver_orcamento.php?id=<?= $o['id'] ?>&mudar_status=aprovado"
                           class="btn btn-sm btn-success ms-1"
                           onclick="return confirm('Aprovar este orçamento?')">✓</a>
                        <a href="ver_orcamento.php?id=<?= $o['id'] ?>&mudar_status=recusado"
                           class="btn btn-sm btn-outline-danger ms-1"
                           onclick="return confirm('Recusar este orçamento?')">✗</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Acções do cliente -->
<div class="card">
    <div class="card-header py-3"><i class="bi bi-lightning me-2"></i>O que pretende fazer?</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <a href="solicitar_orcamento.php" class="btn btn-primary w-100 py-3">
                    <i class="bi bi-plus-circle fs-4 d-block mb-1"></i>
                    Solicitar Novo Orçamento
                </a>
            </div>
            <div class="col-md-6">
                <a href="meus_orcamentos.php" class="btn btn-outline-secondary w-100 py-3">
                    <i class="bi bi-file-earmark-text fs-4 d-block mb-1"></i>
                    Ver Todos os Meus Orçamentos
                </a>
            </div>
            <div class="col-md-6">
                <a href="perfil.php" class="btn btn-outline-secondary w-100 py-3">
                    <i class="bi bi-person-circle fs-4 d-block mb-1"></i>
                    Editar o Meu Perfil
                </a>
            </div>
            <div class="col-md-6">
                <a href="meus_orcamentos.php?status=aprovado" class="btn btn-outline-success w-100 py-3">
                    <i class="bi bi-check-circle fs-4 d-block mb-1"></i>
                    Ver Orçamentos Aprovados
                </a>
            </div>
        </div>
    </div>
</div>

<?php
}

include '../includes/footer.php';
?>
