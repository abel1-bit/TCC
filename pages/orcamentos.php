<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarNivel(['admin', 'funcionario']);

$titulo_pagina = 'Orçamentos – OrcaSystem';
$msg = '';

if (isset($_GET['deletar'])) {
    $id = intval($_GET['deletar']);
    mysqli_query($conn, "DELETE FROM orcamentos WHERE id=$id");
    $msg = '<div class="alert alert-success">Orçamento excluído.</div>';
}

$busca  = mysqli_real_escape_string($conn, trim($_GET['q'] ?? ''));
$status = mysqli_real_escape_string($conn, trim($_GET['status'] ?? ''));

$where = "WHERE 1=1";
if ($busca)  $where .= " AND (o.numero LIKE '%$busca%' OR c.nome LIKE '%$busca%' OR o.titulo LIKE '%$busca%')";
if ($status) $where .= " AND o.status='$status'";

$orcamentos = mysqli_query($conn,
    "SELECT o.*, c.nome as cliente_nome
     FROM orcamentos o
     JOIN clientes c ON c.id = o.cliente_id
     $where
     ORDER BY o.criado_em DESC"
);

include '../includes/header.php';
?>

<div class="page-header d-flex align-items-start justify-content-between">
  <div>
    <h2><i class="bi bi-file-earmark-text me-2"></i>Orçamentos</h2>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="dashboard.php" class="text-muted text-decoration-none">Dashboard</a></li>
        <li class="breadcrumb-item active" style="font-size:13px">Orçamentos</li>
      </ol>
    </nav>
  </div>
  <div class="d-flex gap-2">
    <a href="exportar_csv.php?tipo=orcamentos" class="btn btn-outline-secondary">
      <i class="bi bi-download me-1"></i>Exportar CSV
    </a>
    <a href="novo_orcamento.php" class="btn btn-primary">
      <i class="bi bi-plus-lg me-1"></i>Novo Orçamento
    </a>
  </div>
</div>

<?= $msg ?>

<!-- Filtros -->
<div class="card mb-3">
  <div class="card-body py-2">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Buscar número, cliente, título..." value="<?= htmlspecialchars($busca) ?>" style="max-width:300px">
      <select name="status" class="form-select form-select-sm" style="max-width:160px">
        <option value="">Todos os status</option>
        <?php foreach (['rascunho','enviado','aprovado','recusado','cancelado'] as $st): ?>
        <option value="<?= $st ?>" <?= $status==$st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
      <a href="orcamentos.php" class="btn btn-sm btn-outline-danger"><i class="bi bi-x"></i> Limpar</a>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr>
            <th>Número</th>
            <th>Cliente</th>
            <th>Título</th>
            <th>Validade</th>
            <th>Total</th>
            <th>Status</th>
            <th>Criado em</th>
            <th>Acções</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($o = mysqli_fetch_assoc($orcamentos)): ?>
          <tr>
            <td><strong><?= htmlspecialchars($o['numero']) ?></strong></td>
            <td><?= htmlspecialchars($o['cliente_nome']) ?></td>
            <td><?= htmlspecialchars($o['titulo']) ?></td>
            <td>
              <?php
                $hoje = date('Y-m-d');
                $val  = $o['validade'];
                $cls  = ($val && $val < $hoje && !in_array($o['status'],['aprovado','cancelado'])) ? 'text-danger' : '';
                echo "<span class='$cls'>" . ($val ? date('d/m/Y', strtotime($val)) : '—') . "</span>";
              ?>
            </td>
            <td><?= formatarMoeda($o['total']) ?></td>
            <td><?= statusBadge($o['status']) ?></td>
            <td><?= date('d/m/Y', strtotime($o['criado_em'])) ?></td>
            <td class="d-flex gap-1">
              <a href="ver_orcamento.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Ver">
                <i class="bi bi-eye"></i>
              </a>
              <a href="novo_orcamento.php?editar=<?= $o['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Editar">
                <i class="bi bi-pencil"></i>
              </a>
              <a href="?deletar=<?= $o['id'] ?>" class="btn btn-sm btn-outline-danger" title="Excluir"
                 onclick="return confirm('Excluir este orçamento?')">
                <i class="bi bi-trash"></i>
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
