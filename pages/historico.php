<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarNivel(['admin']);

$titulo_pagina = 'Histórico – OrcaSystem';

$historico = mysqli_query($conn,
    "SELECT h.*, u.nome as user_nome
     FROM historico h
     LEFT JOIN usuarios u ON u.id = h.usuario_id
     ORDER BY h.criado_em DESC LIMIT 200"
);

include '../includes/header.php';
?>

<div class="page-header">
  <h2><i class="bi bi-clock-history me-2"></i>Histórico de Actividades</h2>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr><th>Data/Hora</th><th>Utilizador</th><th>Módulo</th><th>Acção</th><th>Descrição</th></tr>
        </thead>
        <tbody>
          <?php while ($h = mysqli_fetch_assoc($historico)): ?>
          <tr>
            <td style="white-space:nowrap;font-size:13px"><?= date('d/m/Y H:i', strtotime($h['criado_em'])) ?></td>
            <td><?= htmlspecialchars($h['user_nome'] ?? '—') ?></td>
            <td><span class="badge bg-secondary"><?= htmlspecialchars($h['tabela']) ?></span></td>
            <td>
              <?php
              $c = ['criar'=>'success','editar'=>'info','excluir'=>'danger','status'=>'warning'][$h['acao']] ?? 'secondary';
              echo "<span class='badge bg-$c'>{$h['acao']}</span>";
              ?>
            </td>
            <td style="font-size:13px"><?= htmlspecialchars($h['descricao']) ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
