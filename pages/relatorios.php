<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarNivel(['admin']);

$titulo_pagina = 'Relatórios – OrcaSystem';

// Por status
$por_status = mysqli_query($conn,
    "SELECT status, COUNT(*) as qtd, SUM(total) as total
     FROM orcamentos GROUP BY status ORDER BY qtd DESC"
);

// Por mês (últimos 6 meses)
$por_mes = mysqli_query($conn,
    "SELECT DATE_FORMAT(criado_em,'%Y-%m') as mes,
            DATE_FORMAT(criado_em,'%m/%Y') as mes_label,
            COUNT(*) as qtd, SUM(total) as total
     FROM orcamentos
     WHERE criado_em >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY mes ORDER BY mes ASC"
);

// Top clientes
$top_clientes = mysqli_query($conn,
    "SELECT c.nome, COUNT(o.id) as qtd, SUM(o.total) as total
     FROM orcamentos o JOIN clientes c ON c.id=o.cliente_id
     WHERE o.status='aprovado'
     GROUP BY c.id ORDER BY total DESC LIMIT 5"
);

// Totais gerais
$totais = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as total_orc,
            SUM(CASE WHEN status='aprovado' THEN total ELSE 0 END) as receita,
            SUM(CASE WHEN status='enviado'  THEN 1 ELSE 0 END) as pendentes
     FROM orcamentos"
));

include '../includes/header.php';
?>

<div class="page-header">
  <h2><i class="bi bi-bar-chart-line me-2"></i>Relatórios</h2>
</div>

<!-- Resumo -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="stat-card text-center">
      <div class="stat-label mb-1">Total de Orçamentos</div>
      <div class="stat-value"><?= $totais['total_orc'] ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card text-center">
      <div class="stat-label mb-1">Receita Aprovada</div>
      <div class="stat-value" style="font-size:18px"><?= formatarMoeda($totais['receita']) ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card text-center">
      <div class="stat-label mb-1">Aguardando Resposta</div>
      <div class="stat-value"><?= $totais['pendentes'] ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Por status -->
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header py-3">Orçamentos por Status</div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead class="table-light">
            <tr><th>Status</th><th>Qtd</th><th>Total</th></tr>
          </thead>
          <tbody>
            <?php while ($r = mysqli_fetch_assoc($por_status)): ?>
            <tr>
              <td><?= statusBadge($r['status']) ?></td>
              <td><?= $r['qtd'] ?></td>
              <td><?= formatarMoeda($r['total']) ?></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Top clientes -->
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header py-3">Top Clientes (Aprovados)</div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead class="table-light">
            <tr><th>Cliente</th><th>Qtd</th><th>Total</th></tr>
          </thead>
          <tbody>
            <?php while ($r = mysqli_fetch_assoc($top_clientes)): ?>
            <tr>
              <td><?= htmlspecialchars($r['nome']) ?></td>
              <td><?= $r['qtd'] ?></td>
              <td><?= formatarMoeda($r['total']) ?></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Por mês -->
  <div class="col-12">
    <div class="card">
      <div class="card-header py-3">Orçamentos por Mês (últimos 6 meses)</div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead class="table-light">
            <tr><th>Mês</th><th>Quantidade</th><th>Total</th></tr>
          </thead>
          <tbody>
            <?php while ($r = mysqli_fetch_assoc($por_mes)): ?>
            <tr>
              <td><?= $r['mes_label'] ?></td>
              <td><?= $r['qtd'] ?></td>
              <td><?= formatarMoeda($r['total']) ?></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
