<?php
/**
 * SISTEMA DE GESTÃO - ESTOQUE DO DIA
 * Versão: 3.5 (Botão Fechar encerra a aba)
 */
define('BASE_DIR', __DIR__);
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';

if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);
if (!in_array($usuario['tipo'], ['Funcionario', 'Admin'])) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estoque do Dia</title>
    
    <link rel="stylesheet" href="./css/style_dashboard.css">
    <link rel="stylesheet" href="./css/style_gestao.css">
    <link rel="stylesheet" href="./css/style_estoque_dia.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="page-centered">

    <div class="principal">
        <header class="header-section">
            <div class="logo-container">
                <div class="logo-text">
                    <h1><i class="fas fa-boxes logo-icon-page"></i> Estoque do Dia</h1>
                    <p class="logo-subtitle">Controle de Produção</p>
                </div>
            </div>
            <!-- ALTERAÇÃO AQUI: onclick="window.close()" -->
            <a href="javascript:void(0)" onclick="window.close()" class="btn-logout" title="Fechar Janela">
                  <i class="fas fa-times"></i> Fechar
            </a>
        </header>

        <!-- BARRA DE FILTROS -->
        <div class="category-nav-container">
            <div class="filters-buttons" id="lista-categorias">
                <div style="padding:10px; color:#999;">Carregando categorias...</div>
            </div>
        </div>

        <div class="crud-header" style="margin-top: 15px;">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="input-busca" placeholder="Buscar produto...">
                <i class="fas fa-times btn-clear-search" id="btn-limpar-busca" title="Limpar busca"></i>
            </div>
            <div class="legenda-estoque">
                <span class="dot dot-ok"></span> Normal
                <span class="dot dot-low"></span> Baixo
                <span class="dot dot-out"></span> Esgotado
            </div>
        </div>

        <div id="container-estoque" class="estoque-grid">
            <div style="text-align:center; padding:40px; color:#999; width:100%;">
                <i class="fas fa-spinner fa-spin fa-2x"></i><br>Carregando...
            </div>
        </div>
    </div>

    <script src="js/estoque_dia.js"></script>
</body>
</html>