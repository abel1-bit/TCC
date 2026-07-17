<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($titulo_pagina ?? 'OrcaSystem') ?></title>
  <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/bootstrap-icons/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', sans-serif; background-color: #f5f6fa; }

    /* Sidebar */
    .sidebar {
      position: fixed; top: 0; left: 0; height: 100vh; width: 250px;
      background: #1e2a3a; overflow-y: auto; z-index: 1000;
      display: flex; flex-direction: column;
    }
    .sidebar-brand {
      padding: 20px 20px 16px;
      border-bottom: 1px solid rgba(255,255,255,0.08);
      flex-shrink: 0;
    }
    .sidebar-brand .brand-icon {
      width: 38px; height: 38px; background: #e94560; border-radius: 10px;
      display: inline-flex; align-items: center; justify-content: center;
      color: #fff; font-weight: 700; font-size: 16px;
      margin-right: 8px; vertical-align: middle;
    }
    .sidebar-brand span { color: #fff; font-weight: 700; font-size: 18px; vertical-align: middle; }
    .nav-section {
      padding: 14px 20px 4px;
      font-size: 10px; font-weight: 600;
      letter-spacing: 1.2px; text-transform: uppercase; color: #4a6278;
    }
    .sidebar .nav-link {
      display: flex; align-items: center; gap: 10px;
      padding: 9px 20px; color: #9ab0cc; font-size: 14px;
      border-left: 3px solid transparent;
      transition: all 0.15s; text-decoration: none;
    }
    .sidebar .nav-link:hover { color: #fff; background: rgba(255,255,255,0.05); }
    .sidebar .nav-link.active { color: #e94560; background: rgba(233,69,96,0.1); border-left-color: #e94560; }
    .sidebar .nav-link i { font-size: 16px; width: 18px; flex-shrink: 0; }
    .sidebar-footer {
      margin-top: auto; padding: 14px 20px; flex-shrink: 0;
      border-top: 1px solid rgba(255,255,255,0.08);
    }
    .sidebar-footer .user-name { color: #fff; font-size: 13px; font-weight: 500; }
    .sidebar-footer .user-role { color: #6c8098; font-size: 11px; }
    .btn-logout {
      background: none; border: none; color: #6c8098;
      cursor: pointer; padding: 4px 6px; border-radius: 6px;
      transition: color 0.2s; line-height: 1;
    }
    .btn-logout:hover { color: #e94560; }

    /* Main content */
    .main-content { margin-left: 250px; padding: 28px; min-height: 100vh; }

    /* Cards */
    .card { border: none; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.07); }
    .card-header {
      background: #fff; border-bottom: 1px solid #f0f0f0;
      font-weight: 600; border-radius: 12px 12px 0 0 !important;
    }

    /* Stat cards */
    .stat-card {
      background: #fff; border-radius: 12px; padding: 20px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.07);
    }
    .stat-card .stat-icon {
      width: 46px; height: 46px; border-radius: 12px;
      display: flex; align-items: center; justify-content: center; font-size: 20px;
    }
    .stat-card .stat-value { font-size: 26px; font-weight: 700; color: #1e2a3a; }
    .stat-card .stat-label { font-size: 13px; color: #7a8a9a; }

    /* Table */
    .table { font-size: 14px; }
    .table th {
      font-size: 11px; font-weight: 600;
      text-transform: uppercase; letter-spacing: 0.5px;
      color: #7a8a9a; border-top: none;
    }

    /* Buttons */
    .btn-primary { background: #e94560; border-color: #e94560; }
    .btn-primary:hover, .btn-primary:focus { background: #c73750; border-color: #c73750; }
    .btn-outline-primary { color: #e94560; border-color: #e94560; }
    .btn-outline-primary:hover { background: #e94560; border-color: #e94560; color: #fff; }

    /* Avatar */
    .avatar {
      width: 36px; height: 36px; border-radius: 50%;
      background: #0f3460; display: flex; align-items: center;
      justify-content: center; color: #fff; font-weight: 700;
      font-size: 13px; flex-shrink: 0;
    }

    /* Page header */
    .page-header { margin-bottom: 24px; }
    .page-header h2 { font-weight: 700; color: #1e2a3a; font-size: 22px; }

    @media (max-width: 768px) {
      .sidebar { transform: translateX(-250px); transition: transform 0.3s; z-index: 1050; }
      .sidebar.open { transform: translateX(0); }
      .main-content { margin-left: 0 !important; padding: 16px; }
      .topbar { display: flex !important; }
    }
    .topbar {
      display: none; position: sticky; top: 0; z-index: 1040;
      background: #1e2a3a; padding: 12px 16px;
      align-items: center; justify-content: space-between;
      box-shadow: 0 2px 8px rgba(0,0,0,.2);
    }
    .topbar-brand { color:#fff; font-weight:700; font-size:16px; display:flex; align-items:center; gap:8px; }
    .topbar-icon { width:30px;height:30px;background:#e94560;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:14px; }
    .sidebar-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:1045; }
    .sidebar-overlay.show { display:block; }
  </style>
</head>
<body>

<div class="topbar" id="topbar">
  <div class="topbar-brand">
    <div class="topbar-icon">O</div>
    OrcaSystem
  </div>
  <button id="btn-sidebar-toggle" style="background:none;border:none;color:#fff;font-size:24px;line-height:1;padding:0;cursor:pointer;">
    <i class="bi bi-list"></i>
  </button>
</div>

<div class="sidebar-overlay" id="sidebar-overlay"></div>

<div class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <span class="brand-icon">O</span>
    <span>OrcaSystem</span>
  </div>

  <?php $nivel = getNivel(); $pag = basename($_SERVER['PHP_SELF']); ?>

  <div class="flex-grow-1">
    <div class="nav-section">Principal</div>
    <a href="dashboard.php" class="nav-link <?= $pag=='dashboard.php'?'active':'' ?>">
      <i class="bi bi-grid-1x2"></i> Dashboard
    </a>

    <?php if ($nivel === 'admin' || $nivel === 'funcionario'): ?>
      <div class="nav-section">Gestão</div>
      <a href="clientes.php" class="nav-link <?= $pag=='clientes.php'?'active':'' ?>">
        <i class="bi bi-people"></i> Clientes
      </a>
      <a href="servicos.php" class="nav-link <?= $pag=='servicos.php'?'active':'' ?>">
        <i class="bi bi-box-seam"></i> Serviços
      </a>
      <a href="orcamentos.php" class="nav-link <?= $pag=='orcamentos.php'?'active':'' ?>">
        <i class="bi bi-file-earmark-text"></i> Orçamentos
      </a>
      <a href="viabilidade.php" class="nav-link <?= $pag=='viabilidade.php'?'active':'' ?>">
        <i class="bi bi-graph-up-arrow"></i> Viabilidade
      </a>
    <?php endif; ?>

    <?php if ($nivel === 'cliente'): ?>
      <div class="nav-section">Minha Área</div>
      <a href="meus_orcamentos.php" class="nav-link <?= $pag=='meus_orcamentos.php'?'active':'' ?>">
        <i class="bi bi-file-earmark-text"></i> Meus Orçamentos
      </a>
      <a href="solicitar_orcamento.php" class="nav-link <?= $pag=='solicitar_orcamento.php'?'active':'' ?>">
        <i class="bi bi-plus-circle"></i> Solicitar Orçamento
      </a>
    <?php endif; ?>

    <?php if ($nivel === 'admin'): ?>
      <div class="nav-section">Relatórios</div>
      <a href="relatorios.php" class="nav-link <?= $pag=='relatorios.php'?'active':'' ?>">
        <i class="bi bi-bar-chart-line"></i> Relatórios
      </a>
      <a href="historico.php" class="nav-link <?= $pag=='historico.php'?'active':'' ?>">
        <i class="bi bi-clock-history"></i> Histórico
      </a>
      <div class="nav-section">Administração</div>
      <a href="usuarios.php" class="nav-link <?= $pag=='usuarios.php'?'active':'' ?>">
        <i class="bi bi-person-badge"></i> Utilizadores
      </a>
    <?php endif; ?>

    <?php if ($nivel === 'admin' || $nivel === 'funcionario'): ?>
      <div class="nav-section">Exportar</div>
      <a href="exportar_csv.php?tipo=orcamentos" class="nav-link">
        <i class="bi bi-file-earmark-arrow-down"></i> Orçamentos CSV
      </a>
      <a href="exportar_csv.php?tipo=clientes" class="nav-link">
        <i class="bi bi-file-earmark-arrow-down"></i> Clientes CSV
      </a>
    <?php endif; ?>

    <div class="nav-section">Conta</div>
    <a href="perfil.php" class="nav-link <?= $pag=='perfil.php'?'active':'' ?>">
      <i class="bi bi-person-circle"></i> Meu Perfil
    </a>
  </div>

  <div class="sidebar-footer">
    <div class="d-flex align-items-center gap-2">
      <div class="avatar"><?= strtoupper(substr(getNomeUsuario(), 0, 2)) ?></div>
      <div class="flex-grow-1 overflow-hidden">
        <div class="user-name text-truncate"><?= htmlspecialchars(getNomeUsuario()) ?></div>
        <div class="user-role"><?= getNivelLabel() ?></div>
      </div>
      <a href="../logout.php" class="btn-logout" title="Sair">
        <i class="bi bi-box-arrow-right fs-5"></i>
      </a>
    </div>
  </div>
</div>

<div class="main-content">
