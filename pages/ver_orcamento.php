<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarLogin();

$id  = intval($_GET['id'] ?? 0);
$orc = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT o.*, c.nome as cli_nome, c.email as cli_email, c.telefone as cli_tel,
            c.cpf_cnpj as cli_doc, c.endereco as cli_end, c.cidade as cli_cidade,
            c.estado as cli_estado,
            u.nome as func_nome
     FROM orcamentos o
     JOIN clientes c ON c.id = o.cliente_id
     JOIN usuarios u ON u.id = o.usuario_id
     WHERE o.id=$id LIMIT 1"
));

if (!$orc) { echo '<p class="p-4 text-danger">Orçamento não encontrado.</p>'; exit; }

// Clientes só podem ver os seus próprios orçamentos
if (getNivel() === 'cliente') {
    $meu_cli = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id FROM clientes WHERE usuario_id=" . intval($_SESSION['usuario_id'])));
    if (!$meu_cli || $meu_cli['id'] != $orc['cliente_id']) {
        echo '<p class="p-4 text-danger">Acesso negado.</p>'; exit;
    }
}

// Mudar status via botão
if (isset($_GET['mudar_status'])) {
    $ns = mysqli_real_escape_string($conn, $_GET['mudar_status']);
    $allowed = ['rascunho','enviado','aprovado','recusado','cancelado'];
    if (in_array($ns, $allowed)) {
        mysqli_query($conn, "UPDATE orcamentos SET status='$ns' WHERE id=$id");
        registrarHistorico($conn, 'orcamentos', $id, 'status', "Status alterado para $ns");
        header("Location: ver_orcamento.php?id=$id");
        exit;
    }
}

$itens = mysqli_query($conn, "SELECT * FROM orcamento_itens WHERE orcamento_id=$id");

$titulo_pagina = 'Orçamento ' . $orc['numero'] . ' – OrcaSystem';
include '../includes/header.php';
?>

<div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-2">
  <div>
    <h2><i class="bi bi-file-earmark-text me-2"></i><?= htmlspecialchars($orc['numero']) ?></h2>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="dashboard.php" class="text-muted text-decoration-none">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="orcamentos.php" class="text-muted text-decoration-none">Orçamentos</a></li>
        <li class="breadcrumb-item active" style="font-size:13px"><?= htmlspecialchars($orc['numero']) ?></li>
      </ol>
    </nav>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if (getNivel() != 'cliente'): ?>
    <a href="novo_orcamento.php?editar=<?= $id ?>" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-pencil me-1"></i>Editar
    </a>
    <?php
    $proximos_status = [
        'rascunho'  => ['enviado'   => 'Enviar ao Cliente'],
        'enviado'   => ['aprovado'  => 'Marcar Aprovado', 'recusado' => 'Marcar Recusado'],
        'aprovado'  => ['cancelado' => 'Cancelar'],
    ];
    if (isset($proximos_status[$orc['status']])):
        foreach ($proximos_status[$orc['status']] as $ns => $label):
            $cls = $ns === 'aprovado' ? 'success' : ($ns === 'recusado' || $ns === 'cancelado' ? 'danger' : 'primary');
    ?>
    <a href="?id=<?= $id ?>&mudar_status=<?= $ns ?>" class="btn btn-<?= $cls ?> btn-sm"
       onclick="return confirm('<?= addslashes($label) ?>?')">
      <?= $label ?>
    </a>
    <?php endforeach; endif; ?>
    <?php endif; ?>
    <a href="imprimir_orcamento.php?id=<?= $id ?>" target="_blank" class="btn btn-outline-dark btn-sm">
      <i class="bi bi-printer me-1"></i>Imprimir / PDF
    </a>
  </div>
</div>

<!-- Documento do Orçamento -->
<div class="card" id="orc-doc">
  <div class="card-body p-4">

    <!-- Cabeçalho -->
    <div class="row mb-4 align-items-center">
      <div class="col-md-6">
        <div class="d-flex align-items-center gap-2 mb-2">
          <div style="width:42px;height:42px;background:#e94560;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:18px;">O</div>
          <span style="font-size:20px;font-weight:700;color:#1e2a3a;">OrcaSystem</span>
        </div>
        <p class="text-muted mb-0" style="font-size:13px">Gestão de Orçamentos</p>
      </div>
      <div class="col-md-6 text-md-end">
        <h3 style="font-size:22px;font-weight:700;color:#1e2a3a;">ORÇAMENTO</h3>
        <p class="mb-0" style="font-size:18px;color:#e94560;font-weight:600;"><?= htmlspecialchars($orc['numero']) ?></p>
        <p class="text-muted mb-0" style="font-size:13px">
          Emitido em: <?= date('d/m/Y', strtotime($orc['criado_em'])) ?><br>
          <?php if ($orc['validade']): ?>
          Válido até: <strong><?= date('d/m/Y', strtotime($orc['validade'])) ?></strong>
          <?php endif; ?>
        </p>
      </div>
    </div>

    <div class="row mb-4">
      <div class="col-md-6">
        <div style="background:#f5f6fa;border-radius:10px;padding:16px;">
          <p class="text-muted mb-1" style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;">Cliente</p>
          <p class="mb-0 fw-bold"><?= htmlspecialchars($orc['cli_nome']) ?></p>
          <?php if ($orc['cli_doc']): ?><p class="mb-0 text-muted" style="font-size:13px"><?= htmlspecialchars($orc['cli_doc']) ?></p><?php endif; ?>
          <?php if ($orc['cli_email']): ?><p class="mb-0 text-muted" style="font-size:13px"><?= htmlspecialchars($orc['cli_email']) ?></p><?php endif; ?>
          <?php if ($orc['cli_cidade']): ?><p class="mb-0 text-muted" style="font-size:13px"><?= htmlspecialchars($orc['cli_cidade'] . ', ' . $orc['cli_estado']) ?></p><?php endif; ?>
        </div>
      </div>
      <div class="col-md-6">
        <div style="background:#f5f6fa;border-radius:10px;padding:16px;">
          <p class="text-muted mb-1" style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;">Estado</p>
          <div class="mb-1"><?= statusBadge($orc['status']) ?></div>
          <p class="mb-0 text-muted" style="font-size:13px">Responsável: <?= htmlspecialchars($orc['func_nome']) ?></p>
          <?php if ($orc['titulo']): ?><p class="mb-0 fw-semibold mt-1"><?= htmlspecialchars($orc['titulo']) ?></p><?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Itens -->
    <table class="table table-bordered mb-0" style="font-size:14px">
      <thead style="background:#1e2a3a;color:#fff;">
        <tr>
          <th style="width:40px">#</th>
          <th>Descrição</th>
          <th style="width:80px" class="text-center">Qtd</th>
          <th style="width:140px" class="text-end">Preço Unit.</th>
          <th style="width:140px" class="text-end">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php $i = 1; while ($item = mysqli_fetch_assoc($itens)): ?>
        <tr>
          <td class="text-muted"><?= $i++ ?></td>
          <td><?= htmlspecialchars($item['descricao']) ?></td>
          <td class="text-center"><?= number_format($item['quantidade'], 2, ',', '.') ?></td>
          <td class="text-end"><?= formatarMoeda($item['preco_unitario']) ?></td>
          <td class="text-end fw-semibold"><?= formatarMoeda($item['subtotal']) ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="4" class="text-end">Subtotal</td>
          <td class="text-end"><?= formatarMoeda($orc['subtotal']) ?></td>
        </tr>
        <?php if ($orc['desconto'] > 0): ?>
        <tr>
          <td colspan="4" class="text-end text-danger">Desconto</td>
          <td class="text-end text-danger">- <?= formatarMoeda($orc['desconto']) ?></td>
        </tr>
        <?php endif; ?>
        <tr style="background:#1e2a3a;color:#fff;font-size:16px;">
          <td colspan="4" class="text-end fw-bold">TOTAL</td>
          <td class="text-end fw-bold"><?= formatarMoeda($orc['total']) ?></td>
        </tr>
      </tfoot>
    </table>

    <?php if ($orc['descricao'] || $orc['observacoes']): ?>
    <div class="mt-4 row g-3">
      <?php if ($orc['descricao']): ?>
      <div class="col-md-6">
        <p style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;color:#7a8a9a;">Descrição</p>
        <p style="font-size:14px"><?= nl2br(htmlspecialchars($orc['descricao'])) ?></p>
      </div>
      <?php endif; ?>
      <?php if ($orc['observacoes']): ?>
      <div class="col-md-6">
        <p style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;color:#7a8a9a;">Observações</p>
        <p style="font-size:14px"><?= nl2br(htmlspecialchars($orc['observacoes'])) ?></p>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

  </div>
</div>

<?php
$scripts_extras = '<style>@media print { .sidebar, .page-header .d-flex > a, .page-header .d-flex > button { display: none !important; } .main-content { margin-left: 0 !important; } }</style>';
include '../includes/footer.php';
?>
