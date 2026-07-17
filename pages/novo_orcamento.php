<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarNivel(['admin', 'funcionario']);

$titulo_pagina = 'Novo Orçamento – OrcaSystem';
$msg = '';
$orc = null;
$itens_existentes = [];

// Modo edição
$editar_id = intval($_GET['editar'] ?? 0);
if ($editar_id > 0) {
    $orc = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orcamentos WHERE id=$editar_id LIMIT 1"));
    $titulo_pagina = 'Editar Orçamento – OrcaSystem';
    $res_itens = mysqli_query($conn, "SELECT * FROM orcamento_itens WHERE orcamento_id=$editar_id");
    while ($item = mysqli_fetch_assoc($res_itens)) $itens_existentes[] = $item;
}

// Salvar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_orc   = intval($_POST['id_orc'] ?? 0);
    $cli_id   = intval($_POST['cliente_id'] ?? 0);
    $titulo   = mysqli_real_escape_string($conn, trim($_POST['titulo'] ?? ''));
    $desc     = mysqli_real_escape_string($conn, trim($_POST['descricao'] ?? ''));
    $status   = $_POST['status'] ?? 'rascunho';
    $validade = $_POST['validade'] ?? '';
    $desconto = floatval($_POST['desconto'] ?? 0);
    $obs      = mysqli_real_escape_string($conn, trim($_POST['observacoes'] ?? ''));
    $uid      = intval($_SESSION['usuario_id']);

    $descricoes  = $_POST['item_desc']     ?? [];
    $quantidades = $_POST['item_qtd']      ?? [];
    $precos      = $_POST['item_preco']    ?? [];
    $servico_ids = $_POST['item_servico']  ?? [];

    $subtotal = 0;
    foreach ($precos as $i => $p) {
        $subtotal += floatval(str_replace(',','.', $p)) * floatval(str_replace(',','.', $quantidades[$i] ?? 1));
    }
    $total = max(0, $subtotal - $desconto);

    $val_sql = $validade ? "'$validade'" : 'NULL';

    if ($id_orc > 0) {
        // Editar
        mysqli_query($conn, "UPDATE orcamentos SET cliente_id=$cli_id, titulo='$titulo', descricao='$desc',
            status='$status', validade=$val_sql, subtotal=$subtotal, desconto=$desconto, total=$total,
            observacoes='$obs' WHERE id=$id_orc");
        mysqli_query($conn, "DELETE FROM orcamento_itens WHERE orcamento_id=$id_orc");
        $oid = $id_orc;
        $msg = '<div class="alert alert-success">Orçamento actualizado com sucesso!</div>';
    } else {
        // Criar
        $numero = gerarNumeroOrcamento($conn);
        mysqli_query($conn, "INSERT INTO orcamentos (numero, cliente_id, usuario_id, titulo, descricao,
            status, validade, subtotal, desconto, total, observacoes)
            VALUES ('$numero', $cli_id, $uid, '$titulo', '$desc', '$status', $val_sql,
            $subtotal, $desconto, $total, '$obs')");
        $oid = mysqli_insert_id($conn);
        registrarHistorico($conn, 'orcamentos', $oid, 'criar', "Orçamento $numero criado");
        $msg = '<div class="alert alert-success">Orçamento criado com sucesso! <a href="ver_orcamento.php?id='.$oid.'">Ver orçamento</a></div>';
    }

    // Salvar itens
    foreach ($descricoes as $i => $d) {
        if (empty(trim($d))) continue;
        $di   = mysqli_real_escape_string($conn, trim($d));
        $qtd  = floatval(str_replace(',','.', $quantidades[$i] ?? 1));
        $pun  = floatval(str_replace(',','.', $precos[$i] ?? 0));
        $sub  = $qtd * $pun;
        $sid  = intval($servico_ids[$i] ?? 0);
        $sid_sql = $sid > 0 ? $sid : 'NULL';
        mysqli_query($conn, "INSERT INTO orcamento_itens (orcamento_id, servico_id, descricao, quantidade, preco_unitario, subtotal)
            VALUES ($oid, $sid_sql, '$di', $qtd, $pun, $sub)");
    }
}

// Dados para formulário
$clientes = mysqli_query($conn, "SELECT id, nome FROM clientes WHERE status='ativo' ORDER BY nome");
$servicos = mysqli_query($conn, "SELECT id, nome, preco_base, unidade FROM servicos WHERE status='ativo' ORDER BY nome");

$servicos_arr = [];
while ($s = mysqli_fetch_assoc($servicos)) $servicos_arr[] = $s;

include '../includes/header.php';
?>

<div class="page-header">
  <h2><i class="bi bi-file-earmark-plus me-2"></i><?= $editar_id ? 'Editar Orçamento' : 'Novo Orçamento' ?></h2>
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="dashboard.php" class="text-muted text-decoration-none">Dashboard</a></li>
      <li class="breadcrumb-item"><a href="orcamentos.php" class="text-muted text-decoration-none">Orçamentos</a></li>
      <li class="breadcrumb-item active" style="font-size:13px"><?= $editar_id ? 'Editar' : 'Novo' ?></li>
    </ol>
  </nav>
</div>

<?= $msg ?>

<form method="POST" action="">
  <input type="hidden" name="id_orc" value="<?= $editar_id ?>">

  <div class="row g-4">
    <!-- Coluna principal -->
    <div class="col-lg-8">

      <!-- Dados gerais -->
      <div class="card mb-4">
        <div class="card-header py-3">Dados do Orçamento</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Cliente <span class="text-danger">*</span></label>
              <select name="cliente_id" class="form-select" required>
                <option value="">Selecione...</option>
                <?php mysqli_data_seek($clientes, 0); while ($c = mysqli_fetch_assoc($clientes)): ?>
                <option value="<?= $c['id'] ?>" <?= ($orc['cliente_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($c['nome']) ?>
                </option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Título</label>
              <input type="text" name="titulo" class="form-control"
                     value="<?= htmlspecialchars($orc['titulo'] ?? '') ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Descrição / Scope</label>
              <textarea name="descricao" class="form-control" rows="2"><?= htmlspecialchars($orc['descricao'] ?? '') ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- Itens -->
      <div class="card mb-4">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
          <span>Itens do Orçamento</span>
          <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-item">
            <i class="bi bi-plus-lg me-1"></i>Adicionar Item
          </button>
        </div>
        <div class="card-body">
          <!-- Cabeçalho da tabela -->
          <div class="row g-2 mb-2" style="font-size:12px;font-weight:600;color:#7a8a9a;text-transform:uppercase;">
            <div class="col-1">#</div>
            <div class="col-4">Descrição</div>
            <div class="col-3">Serviço (opcional)</div>
            <div class="col-1">Qtd</div>
            <div class="col-2">Preço Unit.</div>
            <div class="col-1"></div>
          </div>

          <div id="itens-container">
            <?php if ($itens_existentes): foreach ($itens_existentes as $idx => $item): ?>
            <div class="row g-2 mb-2 item-row align-items-center" data-idx="<?= $idx ?>">
              <div class="col-1">
                <span class="badge bg-secondary item-num"><?= $idx + 1 ?></span>
              </div>
              <div class="col-4">
                <input type="text" name="item_desc[]" class="form-control form-control-sm" required
                       placeholder="Descrição do item"
                       value="<?= htmlspecialchars($item['descricao']) ?>">
              </div>
              <div class="col-3">
                <select name="item_servico[]" class="form-select form-select-sm item-servico">
                  <option value="">Personalizado</option>
                  <?php foreach ($servicos_arr as $s): ?>
                  <option value="<?= $s['id'] ?>"
                          data-preco="<?= $s['preco_base'] ?>"
                          data-nome="<?= htmlspecialchars($s['nome']) ?>"
                          <?= $item['servico_id'] == $s['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['nome']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-1">
                <input type="number" name="item_qtd[]" class="form-control form-control-sm item-qtd"
                       step="0.01" min="0.01" value="<?= $item['quantidade'] ?>">
              </div>
              <div class="col-2">
                <input type="number" name="item_preco[]" class="form-control form-control-sm item-preco"
                       step="0.01" min="0" value="<?= $item['preco_unitario'] ?>">
              </div>
              <div class="col-1">
                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-item">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
            </div>
            <?php endforeach; else: ?>
            <!-- Item vazio inicial -->
            <div class="row g-2 mb-2 item-row align-items-center" data-idx="0">
              <div class="col-1"><span class="badge bg-secondary item-num">1</span></div>
              <div class="col-4">
                <input type="text" name="item_desc[]" class="form-control form-control-sm" required placeholder="Descrição do item">
              </div>
              <div class="col-3">
                <select name="item_servico[]" class="form-select form-select-sm item-servico">
                  <option value="">Personalizado</option>
                  <?php foreach ($servicos_arr as $s): ?>
                  <option value="<?= $s['id'] ?>" data-preco="<?= $s['preco_base'] ?>" data-nome="<?= htmlspecialchars($s['nome']) ?>">
                    <?= htmlspecialchars($s['nome']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-1"><input type="number" name="item_qtd[]" class="form-control form-control-sm item-qtd" value="1" step="0.01" min="0.01"></div>
              <div class="col-2"><input type="number" name="item_preco[]" class="form-control form-control-sm item-preco" value="0" step="0.01" min="0"></div>
              <div class="col-1">
                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-item"><i class="bi bi-trash"></i></button>
              </div>
            </div>
            <?php endif; ?>
          </div>

          <!-- Total dos itens -->
          <div class="border-top pt-3 mt-2">
            <div class="d-flex justify-content-end">
              <table style="font-size:14px;">
                <tr>
                  <td class="pe-4 text-muted">Subtotal</td>
                  <td class="text-end fw-semibold" id="display-subtotal">AOA 0,00</td>
                </tr>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Observações -->
      <div class="card mb-4">
        <div class="card-header py-3">Observações</div>
        <div class="card-body">
          <textarea name="observacoes" class="form-control" rows="3"><?= htmlspecialchars($orc['observacoes'] ?? '') ?></textarea>
        </div>
      </div>
    </div>

    <!-- Coluna lateral -->
    <div class="col-lg-4">
      <div class="card mb-3 sticky-top" style="top:20px">
        <div class="card-header py-3">Configurações</div>
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <?php foreach (['rascunho','enviado','aprovado','recusado','cancelado'] as $st): ?>
              <option value="<?= $st ?>" <?= ($orc['status'] ?? 'rascunho') == $st ? 'selected' : '' ?>>
                <?= ucfirst($st) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Data de Validade</label>
            <input type="date" name="validade" class="form-control"
                   value="<?= $orc['validade'] ?? '' ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Desconto (AOA)</label>
            <input type="number" name="desconto" id="input-desconto" class="form-control"
                   step="0.01" min="0" value="<?= $orc['desconto'] ?? '0' ?>">
          </div>
          <hr>
          <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Subtotal</span>
            <span id="side-subtotal">AOA 0,00</span>
          </div>
          <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Desconto</span>
            <span id="side-desconto" class="text-danger">- AOA 0,00</span>
          </div>
          <div class="d-flex justify-content-between fw-bold" style="font-size:16px">
            <span>Total</span>
            <span id="side-total">AOA 0,00</span>
          </div>
          <hr>
          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-check-lg me-1"></i><?= $editar_id ? 'Salvar Alterações' : 'Criar Orçamento' ?>
          </button>
          <a href="orcamentos.php" class="btn btn-outline-secondary w-100 mt-2">Cancelar</a>
        </div>
      </div>
    </div>
  </div>
</form>

<?php
$servicos_json = json_encode($servicos_arr);
$scripts_extras = <<<SCRIPT
<script>
const servicos = $servicos_json;

function fmtAOA(v) {
  return 'AOA ' + parseFloat(v||0).toLocaleString('pt-BR', {minimumFractionDigits:2, maximumFractionDigits:2});
}

function recalcular() {
  let sub = 0;
  document.querySelectorAll('.item-row').forEach(row => {
    const qtd   = parseFloat(row.querySelector('.item-qtd').value)  || 0;
    const preco = parseFloat(row.querySelector('.item-preco').value) || 0;
    sub += qtd * preco;
  });
  const desc  = parseFloat(document.getElementById('input-desconto').value) || 0;
  const total = Math.max(0, sub - desc);
  document.getElementById('display-subtotal').textContent = fmtAOA(sub);
  document.getElementById('side-subtotal').textContent    = fmtAOA(sub);
  document.getElementById('side-desconto').textContent    = '- ' + fmtAOA(desc);
  document.getElementById('side-total').textContent       = fmtAOA(total);
}

function buildItemOptions(selected) {
  let html = '<option value="">Personalizado</option>';
  servicos.forEach(s => {
    html += `<option value="\${s.id}" data-preco="\${s.preco_base}" data-nome="\${s.nome}" \${selected==s.id?'selected':''}>\${s.nome}</option>`;
  });
  return html;
}

function addItemRow() {
  const cont = document.getElementById('itens-container');
  const idx  = cont.querySelectorAll('.item-row').length;
  const div  = document.createElement('div');
  div.className = 'row g-2 mb-2 item-row align-items-center';
  div.dataset.idx = idx;
  div.innerHTML = `
    <div class="col-1"><span class="badge bg-secondary item-num">\${idx+1}</span></div>
    <div class="col-4"><input type="text" name="item_desc[]" class="form-control form-control-sm" required placeholder="Descrição do item"></div>
    <div class="col-3"><select name="item_servico[]" class="form-select form-select-sm item-servico">\${buildItemOptions(0)}</select></div>
    <div class="col-1"><input type="number" name="item_qtd[]" class="form-control form-control-sm item-qtd" value="1" step="0.01" min="0.01"></div>
    <div class="col-2"><input type="number" name="item_preco[]" class="form-control form-control-sm item-preco" value="0" step="0.01" min="0"></div>
    <div class="col-1"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-item"><i class="bi bi-trash"></i></button></div>
  `;
  cont.appendChild(div);
  bindRow(div);
  renumerar();
}

function renumerar() {
  document.querySelectorAll('.item-row').forEach((row, i) => {
    row.querySelector('.item-num').textContent = i + 1;
  });
}

function bindRow(row) {
  row.querySelector('.item-servico').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    if (opt.value) {
      row.querySelector('.item-preco').value = opt.dataset.preco || 0;
      if (!row.querySelector('[name="item_desc[]"]').value) {
        row.querySelector('[name="item_desc[]"]').value = opt.dataset.nome || '';
      }
    }
    recalcular();
  });
  row.querySelector('.item-qtd').addEventListener('input', recalcular);
  row.querySelector('.item-preco').addEventListener('input', recalcular);
  row.querySelector('.btn-remove-item').addEventListener('click', function() {
    if (document.querySelectorAll('.item-row').length > 1) {
      row.remove(); renumerar(); recalcular();
    }
  });
}

document.getElementById('btn-add-item').addEventListener('click', addItemRow);
document.getElementById('input-desconto').addEventListener('input', recalcular);

document.querySelectorAll('.item-row').forEach(bindRow);
recalcular();
</script>
SCRIPT;
include '../includes/footer.php';
?>
