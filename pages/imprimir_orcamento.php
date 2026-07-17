<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarLogin();

$id  = intval($_GET['id'] ?? 0);
$orc = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT o.*, c.nome as cli_nome, c.email as cli_email, c.telefone as cli_tel,
            c.cpf_cnpj as cli_doc, c.endereco as cli_end, c.cidade as cli_cidade,
            c.estado as cli_estado, u.nome as func_nome
     FROM orcamentos o
     JOIN clientes c ON c.id = o.cliente_id
     JOIN usuarios u ON u.id = o.usuario_id
     WHERE o.id=$id LIMIT 1"
));

if (!$orc) { echo '<p>Orçamento não encontrado.</p>'; exit; }

// Cliente só pode ver os seus
if (getNivel() === 'cliente') {
    $meu = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id FROM clientes WHERE usuario_id=".intval($_SESSION['usuario_id'])));
    if (!$meu || $meu['id'] != $orc['cliente_id']) { echo '<p>Acesso negado.</p>'; exit; }
}

$itens = mysqli_query($conn, "SELECT * FROM orcamento_itens WHERE orcamento_id=$id");
$itens_arr = [];
while ($it = mysqli_fetch_assoc($itens)) $itens_arr[] = $it;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Orçamento <?= htmlspecialchars($orc['numero']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            color: #1e2a3a;
            background: #fff;
            font-size: 13px;
            padding: 40px;
        }
        .no-print {
            position: fixed; top: 20px; right: 20px;
            display: flex; gap: 8px; z-index: 999;
        }
        .btn {
            padding: 10px 20px; border-radius: 8px; cursor: pointer;
            font-family: 'Inter', sans-serif; font-size: 13px;
            font-weight: 600; border: none; text-decoration: none;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-print { background: #1e2a3a; color: #fff; }
        .btn-back  { background: #f5f6fa; color: #1e2a3a; border: 1px solid #dee2e6; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 20px; }
            @page { margin: 15mm; size: A4; }
        }

        .doc { max-width: 820px; margin: 0 auto; }

        /* Cabeçalho */
        .doc-header {
            display: flex; justify-content: space-between; align-items: flex-start;
            margin-bottom: 36px; padding-bottom: 24px;
            border-bottom: 3px solid #e94560;
        }
        .brand { display: flex; align-items: center; gap: 10px; }
        .brand-icon {
            width: 46px; height: 46px; background: #e94560; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 700; font-size: 20px;
        }
        .brand-name { font-size: 22px; font-weight: 700; color: #1e2a3a; }
        .brand-sub  { font-size: 12px; color: #7a8a9a; }
        .doc-meta { text-align: right; }
        .doc-numero { font-size: 26px; font-weight: 700; color: #e94560; }
        .doc-label  { font-size: 11px; color: #7a8a9a; text-transform: uppercase; letter-spacing: 1px; }
        .doc-data   { font-size: 13px; color: #5a6a7a; }

        /* Partes */
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 28px; }
        .party-box {
            background: #f5f6fa; border-radius: 10px; padding: 16px;
        }
        .party-box .label {
            font-size: 10px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1.2px; color: #7a8a9a; margin-bottom: 8px;
        }
        .party-box .name { font-size: 15px; font-weight: 700; color: #1e2a3a; margin-bottom: 4px; }
        .party-box .info { font-size: 12px; color: #5a6a7a; line-height: 1.6; }

        /* Status */
        .status-bar {
            display: flex; align-items: center; gap: 12px;
            margin-bottom: 24px; padding: 12px 16px;
            border-radius: 8px; background: #f5f6fa;
            font-size: 13px;
        }
        .status-pill {
            padding: 4px 12px; border-radius: 20px; font-weight: 600; font-size: 12px;
        }
        .s-rascunho  { background:#fff3cd; color:#856404; }
        .s-enviado   { background:#cfe2ff; color:#084298; }
        .s-aprovado  { background:#d1e7dd; color:#0f5132; }
        .s-recusado  { background:#f8d7da; color:#842029; }
        .s-cancelado { background:#e2e3e5; color:#41464b; }

        /* Título do orçamento */
        .orc-titulo { margin-bottom: 24px; }
        .orc-titulo h3 { font-size: 18px; font-weight: 600; color: #1e2a3a; }
        .orc-titulo p  { font-size: 13px; color: #5a6a7a; margin-top: 4px; }

        /* Tabela de itens */
        table { width: 100%; border-collapse: collapse; margin-bottom: 0; }
        thead tr { background: #1e2a3a; color: #fff; }
        thead th { padding: 12px 14px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.8px; }
        thead th:last-child, thead th:nth-last-child(2), thead th:nth-last-child(3) { text-align: right; }
        tbody tr { border-bottom: 1px solid #f0f0f0; }
        tbody tr:nth-child(even) { background: #fafafa; }
        tbody td { padding: 11px 14px; font-size: 13px; vertical-align: middle; }
        tbody td:last-child, tbody td:nth-last-child(2), tbody td:nth-last-child(3) { text-align: right; }
        tfoot tr { background: #f5f6fa; }
        tfoot td { padding: 10px 14px; font-size: 13px; }
        tfoot td:last-child { text-align: right; font-weight: 600; }
        .total-row { background: #1e2a3a !important; color: #fff; }
        .total-row td { padding: 14px !important; font-size: 15px !important; font-weight: 700 !important; }
        .total-row td:last-child { color: #fff !important; }

        /* Rodapé do doc */
        .doc-footer {
            margin-top: 40px; padding-top: 20px;
            border-top: 1px solid #e9ecef;
            display: grid; grid-template-columns: 1fr 1fr;
            gap: 30px; font-size: 12px; color: #7a8a9a;
        }
        .sign-line {
            border-top: 1px solid #1e2a3a; padding-top: 8px;
            margin-top: 40px; color: #1e2a3a; font-size: 12px;
        }
        .obs-box {
            background: #fffbf0; border-left: 3px solid #f4a522;
            padding: 12px 16px; border-radius: 0 8px 8px 0;
            margin-top: 20px; font-size: 13px;
        }
        .obs-box strong { color: #856404; }

        .items-section { margin-bottom: 24px; }
        .section-label {
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1px; color: #7a8a9a; margin-bottom: 10px;
        }
    </style>
</head>
<body>

<div class="no-print">
    <a href="ver_orcamento.php?id=<?= $id ?>" class="btn btn-back">← Voltar</a>
    <button onclick="window.print()" class="btn btn-print">🖨️ Imprimir / Guardar PDF</button>
</div>

<div class="doc">

    <!-- Cabeçalho -->
    <div class="doc-header">
        <div class="brand">
            <div class="brand-icon">O</div>
            <div>
                <div class="brand-name">OrcaSystem</div>
                <div class="brand-sub">Gestão de Orçamentos</div>
            </div>
        </div>
        <div class="doc-meta">
            <div class="doc-label">Orçamento</div>
            <div class="doc-numero"><?= htmlspecialchars($orc['numero']) ?></div>
            <div class="doc-data">
                Emitido em: <strong><?= date('d/m/Y', strtotime($orc['criado_em'])) ?></strong><br>
                <?php if ($orc['validade']): ?>
                Válido até: <strong><?= date('d/m/Y', strtotime($orc['validade'])) ?></strong>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Status -->
    <div class="status-bar">
        <span>Estado:</span>
        <?php
        $scls = ['rascunho'=>'s-rascunho','enviado'=>'s-enviado','aprovado'=>'s-aprovado',
                 'recusado'=>'s-recusado','cancelado'=>'s-cancelado'];
        $slbl = ['rascunho'=>'Rascunho','enviado'=>'Enviado','aprovado'=>'Aprovado',
                 'recusado'=>'Recusado','cancelado'=>'Cancelado'];
        $s = $orc['status'];
        ?>
        <span class="status-pill <?= $scls[$s] ?? '' ?>"><?= $slbl[$s] ?? ucfirst($s) ?></span>
        <span style="margin-left:auto;color:#5a6a7a">Responsável: <strong><?= htmlspecialchars($orc['func_nome']) ?></strong></span>
    </div>

    <!-- Partes -->
    <div class="parties">
        <div class="party-box">
            <div class="label">Para (Cliente)</div>
            <div class="name"><?= htmlspecialchars($orc['cli_nome']) ?></div>
            <div class="info">
                <?php if ($orc['cli_doc']): ?><?= htmlspecialchars($orc['cli_doc']) ?><br><?php endif; ?>
                <?php if ($orc['cli_email']): ?><?= htmlspecialchars($orc['cli_email']) ?><br><?php endif; ?>
                <?php if ($orc['cli_tel']): ?><?= htmlspecialchars($orc['cli_tel']) ?><br><?php endif; ?>
                <?php if ($orc['cli_cidade']): ?><?= htmlspecialchars($orc['cli_cidade'] . ($orc['cli_estado'] ? ', '.$orc['cli_estado'] : '')) ?><?php endif; ?>
            </div>
        </div>
        <div class="party-box">
            <div class="label">De (Empresa)</div>
            <div class="name">OrcaSystem</div>
            <div class="info">
                Luanda, Angola<br>
                contacto@orcasystem.com<br>
                <?= date('d/m/Y', strtotime($orc['criado_em'])) ?>
            </div>
        </div>
    </div>

    <!-- Título -->
    <?php if ($orc['titulo'] || $orc['descricao']): ?>
    <div class="orc-titulo">
        <?php if ($orc['titulo']): ?><h3><?= htmlspecialchars($orc['titulo']) ?></h3><?php endif; ?>
        <?php if ($orc['descricao']): ?><p><?= nl2br(htmlspecialchars($orc['descricao'])) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Itens -->
    <div class="items-section">
        <div class="section-label">Itens do Orçamento</div>
        <table>
            <thead>
                <tr>
                    <th style="width:36px">#</th>
                    <th>Descrição</th>
                    <th style="width:70px;text-align:center">Qtd</th>
                    <th style="width:150px">Preço Unit.</th>
                    <th style="width:150px">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($itens_arr as $i => $it): ?>
                <tr>
                    <td style="color:#7a8a9a"><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($it['descricao']) ?></td>
                    <td style="text-align:center"><?= number_format($it['quantidade'], 2, ',', '.') ?></td>
                    <td><?= formatarMoeda($it['preco_unitario']) ?></td>
                    <td><?= formatarMoeda($it['subtotal']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align:right;color:#7a8a9a">Subtotal</td>
                    <td><?= formatarMoeda($orc['subtotal']) ?></td>
                </tr>
                <?php if ($orc['desconto'] > 0): ?>
                <tr>
                    <td colspan="4" style="text-align:right;color:#e94560">Desconto</td>
                    <td style="color:#e94560">– <?= formatarMoeda($orc['desconto']) ?></td>
                </tr>
                <?php endif; ?>
                <tr class="total-row">
                    <td colspan="4" style="text-align:right">TOTAL</td>
                    <td><?= formatarMoeda($orc['total']) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Observações -->
    <?php if ($orc['observacoes']): ?>
    <div class="obs-box">
        <strong>Observações:</strong><br>
        <?= nl2br(htmlspecialchars($orc['observacoes'])) ?>
    </div>
    <?php endif; ?>

    <!-- Assinaturas -->
    <div class="doc-footer">
        <div>
            <div class="sign-line">Assinatura do Cliente</div>
            <div style="margin-top:4px"><?= htmlspecialchars($orc['cli_nome']) ?></div>
        </div>
        <div>
            <div class="sign-line">Assinatura / Carimbo</div>
            <div style="margin-top:4px">OrcaSystem</div>
        </div>
    </div>

    <div style="margin-top:30px;text-align:center;font-size:11px;color:#aaa;border-top:1px solid #f0f0f0;padding-top:16px">
        Documento gerado pelo OrcaSystem em <?= date('d/m/Y \à\s H:i') ?>
    </div>

</div>
</body>
</html>
