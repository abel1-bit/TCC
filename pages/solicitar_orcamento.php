<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarNivel(['cliente']);

$titulo_pagina = 'Solicitar Orçamento – OrcaSystem';
$msg = '';

// Buscar o cliente associado ao utilizador logado
$uid = intval($_SESSION['usuario_id']);
$cliente = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT id, nome FROM clientes WHERE usuario_id=$uid LIMIT 1"
));

// Se não tiver cliente associado, criar automaticamente
if (!$cliente) {
    $nome  = mysqli_real_escape_string($conn, $_SESSION['nome']);
    $email = mysqli_real_escape_string($conn, $_SESSION['email']);
    mysqli_query($conn, "INSERT INTO clientes (usuario_id, nome, email) VALUES ($uid,'$nome','$email')");
    $cli_id = mysqli_insert_id($conn);
    $cliente = ['id' => $cli_id, 'nome' => $_SESSION['nome']];
}

$servicos = mysqli_query($conn,
    "SELECT id, nome, descricao, preco_base, unidade, categoria
     FROM servicos WHERE status='ativo' ORDER BY categoria, nome"
);
$servicos_arr = [];
while ($s = mysqli_fetch_assoc($servicos)) $servicos_arr[] = $s;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cli_id  = intval($cliente['id']);
    $titulo  = mysqli_real_escape_string($conn, trim($_POST['titulo'] ?? ''));
    $desc    = mysqli_real_escape_string($conn, trim($_POST['descricao'] ?? ''));
    $obs     = mysqli_real_escape_string($conn, trim($_POST['observacoes'] ?? ''));
    $sids    = $_POST['servicos_sel'] ?? [];

    if (empty($titulo)) {
        $msg = '<div class="alert alert-danger">O título é obrigatório.</div>';
    } else {
        // Criar orçamento com status rascunho (aguarda funcionário finalizar)
        $numero = gerarNumeroOrcamento($conn);
        // funcionário padrão: admin (id=1)
        $admin  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM usuarios WHERE nivel_acesso='admin' LIMIT 1"));
        $admin_id = $admin['id'] ?? 1;

        mysqli_query($conn, "INSERT INTO orcamentos
            (numero, cliente_id, usuario_id, titulo, descricao, observacoes, status)
            VALUES ('$numero',$cli_id,$admin_id,'$titulo','$desc','$obs','rascunho')");
        $oid = mysqli_insert_id($conn);

        // Adicionar serviços selecionados como itens
        foreach ($sids as $sid) {
            $sid = intval($sid);
            $sv  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM servicos WHERE id=$sid LIMIT 1"));
            if ($sv) {
                $snome = mysqli_real_escape_string($conn, $sv['nome']);
                $preco = floatval($sv['preco_base']);
                mysqli_query($conn, "INSERT INTO orcamento_itens
                    (orcamento_id, servico_id, descricao, quantidade, preco_unitario, subtotal)
                    VALUES ($oid,$sid,'$snome',1,$preco,$preco)");
            }
        }

        // Actualizar totais
        $totais = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT SUM(subtotal) as s FROM orcamento_itens WHERE orcamento_id=$oid"));
        $sub = floatval($totais['s']);
        mysqli_query($conn, "UPDATE orcamentos SET subtotal=$sub, total=$sub WHERE id=$oid");

        registrarHistorico($conn, 'orcamentos', $oid, 'criar', "Solicitação de orçamento '$numero' pelo cliente");
        $msg = '<div class="alert alert-success">
            <strong>Solicitação enviada!</strong> O orçamento <strong>'.$numero.'</strong> foi criado e será analisado pela nossa equipa.
            <a href="meus_orcamentos.php" class="alert-link ms-2">Ver meus orçamentos →</a>
        </div>';
    }
}

// Agrupar serviços por categoria
$por_cat = [];
foreach ($servicos_arr as $s) {
    $cat = $s['categoria'] ?: 'Geral';
    $por_cat[$cat][] = $s;
}

include '../includes/header.php';
?>

<div class="page-header">
    <h2><i class="bi bi-plus-circle me-2"></i>Solicitar Orçamento</h2>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="dashboard.php" class="text-muted text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item active" style="font-size:13px">Solicitar Orçamento</li>
        </ol>
    </nav>
</div>

<?= $msg ?>

<form method="POST" action="">
    <div class="row g-4">
        <div class="col-lg-8">

            <!-- Informações da solicitação -->
            <div class="card mb-4">
                <div class="card-header py-3">Informações da Solicitação</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Título / Assunto <span class="text-danger">*</span></label>
                        <input type="text" name="titulo" class="form-control" required
                               placeholder="Ex: Desenvolvimento do site da empresa"
                               value="<?= htmlspecialchars($_POST['titulo'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descrição detalhada</label>
                        <textarea name="descricao" class="form-control" rows="4"
                                  placeholder="Descreva o que precisa, contexto, prazo desejado..."><?= htmlspecialchars($_POST['descricao'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Observações adicionais</label>
                        <textarea name="observacoes" class="form-control" rows="2"
                                  placeholder="Alguma informação extra relevante..."><?= htmlspecialchars($_POST['observacoes'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Serviços de interesse -->
            <div class="card mb-4">
                <div class="card-header py-3">Serviços de Interesse <span class="text-muted" style="font-size:13px;font-weight:400">(opcional — seleccione os que se aplicam)</span></div>
                <div class="card-body">
                    <?php foreach ($por_cat as $cat => $svcs): ?>
                    <p class="text-muted mb-2" style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;"><?= htmlspecialchars($cat) ?></p>
                    <div class="row g-2 mb-3">
                        <?php foreach ($svcs as $s): ?>
                        <div class="col-md-6">
                            <label class="d-flex align-items-start gap-2 p-3 border rounded-3 cursor-pointer"
                                   style="cursor:pointer;transition:background 0.15s;"
                                   onmouseover="this.style.background='#f8f9fa'" onmouseout="this.style.background=''">
                                <input type="checkbox" name="servicos_sel[]"
                                       value="<?= $s['id'] ?>" class="form-check-input mt-0 flex-shrink-0"
                                       <?= in_array($s['id'], (array)($_POST['servicos_sel'] ?? [])) ? 'checked' : '' ?>>
                                <div>
                                    <div style="font-size:14px;font-weight:500"><?= htmlspecialchars($s['nome']) ?></div>
                                    <?php if ($s['descricao']): ?>
                                    <div style="font-size:12px;color:#7a8a9a"><?= htmlspecialchars($s['descricao']) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size:12px;color:#e94560;font-weight:600;margin-top:2px">
                                        A partir de <?= formatarMoeda($s['preco_base']) ?> / <?= $s['unidade'] ?>
                                    </div>
                                </div>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Lateral -->
        <div class="col-lg-4">
            <div class="card sticky-top" style="top:20px">
                <div class="card-header py-3">Resumo</div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-3 p-2 rounded" style="background:#f5f6fa">
                        <div class="avatar"><?= strtoupper(substr($cliente['nome'],0,2)) ?></div>
                        <div>
                            <div style="font-size:13px;font-weight:600"><?= htmlspecialchars($cliente['nome']) ?></div>
                            <div style="font-size:12px;color:#7a8a9a">Cliente</div>
                        </div>
                    </div>
                    <p style="font-size:13px;color:#7a8a9a">
                        A sua solicitação será recebida pela nossa equipa e um orçamento detalhado será elaborado o mais breve possível.
                    </p>
                    <hr>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-send me-1"></i>Enviar Solicitação
                    </button>
                    <a href="dashboard.php" class="btn btn-outline-secondary w-100 mt-2">Cancelar</a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php include '../includes/footer.php'; ?>
