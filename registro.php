<?php
/**
 * TELA DE REGISTRO - FINAL V49.0 (ORDEM REAJUSTADA)
 */
define('BASE_DIR', __DIR__);
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/config_empresa.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (estaAutenticado()) { header('Location: dashboard.php'); exit; }

$nomeEmpresa = htmlspecialchars($empresaConfig['nome']);
$logoEmpresa = $empresaConfig['logo'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Criar Conta - <?php echo $nomeEmpresa; ?></title>
    
    <link rel="stylesheet" href="css/style_login.css">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.default.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <link rel="stylesheet" href="css/style_registro.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="background-animation"></div>

    <section class="layout-registro">
        <div class="wrapper-registro">
            
            <div class="registro-logo-area">
                <?php if (!empty($logoEmpresa)): ?>
                    <img src="<?php echo $logoEmpresa; ?>" alt="Logo">
                <?php else: ?>
                    <div class="logo-icon"><i class="fas fa-user-plus"></i></div>
                <?php endif; ?>
                <h1><?php echo $nomeEmpresa; ?></h1>
            </div>

            <div class="registro-card">
                <div class="registro-header">
                    <h2>Criar Nova Conta</h2>
                    <p>Preencha os dados abaixo</p>
                </div>

                <form id="formRegistro" novalidate>
                    <!-- GRID DE 12 COLUNAS -->
                    <div class="registro-grid">
                        
                        <!-- LINHA 1: Nome (75%) + CPF (25%) -->
                        <div class="form-group col-9">
                            <label class="form-label">Nome Completo</label>
                            <div class="input-box">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" id="nome" class="form-control" placeholder="Nome Completo" required>
                            </div>
                        </div>

                        <div class="form-group col-3">
                            <label class="form-label">CPF</label>
                            <div class="input-box">
                                <i class="fas fa-id-card input-icon"></i>
                                <input type="text" id="cpf" class="form-control" placeholder="000.000.000-00" maxlength="14" inputmode="numeric" required>
                            </div>
                        </div>

                        <!-- LINHA 2: Email (33%) + Whats (33%) + Nascimento (33%) -->
                        <div class="form-group col-4">
                            <label class="form-label">E-mail</label>
                            <div class="input-box">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" id="email" class="form-control" placeholder="email@exemplo.com">
                            </div>
                        </div>

                        <div class="form-group col-4">
                            <label class="form-label">WhatsApp</label>
                            <div class="input-box">
                                <i class="fab fa-whatsapp input-icon"></i>
                                <input type="tel" id="telefone" class="form-control" placeholder="(00) 00000-0000" maxlength="15" required>
                            </div>
                        </div>

                        <div class="form-group col-4">
                            <label class="form-label">Nascimento</label>
                            <div class="input-box">
                                <i class="fas fa-calendar-alt input-icon"></i>
                                <input type="date" id="nascimento" class="form-control" required>
                            </div>
                        </div>

                        <!-- LINHA 3: CEP (25%) + Endereço (75%) -->
                        <div class="form-group col-3">
                            <label class="form-label">CEP</label>
                            <div class="input-box">
                                <i class="fas fa-search-location input-icon"></i>
                                <input type="text" id="cep" class="form-control" placeholder="00000-000" maxlength="9" inputmode="numeric">
                            </div>
                        </div>

                        <div class="form-group col-9">
                            <label class="form-label">Endereço (Rua, Nº, Qd, Lt)</label>
                            <div class="input-box">
                                <i class="fas fa-map-marker-alt input-icon"></i>
                                <input type="text" id="endereco" class="form-control" placeholder="Rua, Número, Quadra..." required>
                            </div>
                        </div>

                        <!-- LINHA 4: Referência (100%) -->
                        <div class="form-group col-12">
                            <label class="form-label">Ponto de Referência</label>
                            <div class="input-box">
                                <i class="fas fa-map-pin input-icon"></i>
                                <input type="text" id="referencia" class="form-control" placeholder="Ex: Próximo ao mercado..." required>
                            </div>
                        </div>

                        <!-- LINHA 5: Bairro (75%) + Taxa (25%) -->
                        <div class="form-group col-9">
                            <label class="form-label">Bairro</label>
                            <div class="input-box">
                                <i class="fas fa-map input-icon"></i>
                                <select id="bairro" class="form-control" required>
                                    <option value="" disabled selected>Selecione...</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group col-3">
                            <label class="form-label">Taxa</label>
                            <div id="taxaInfo" class="taxa-box">
                                R$ 0,00
                            </div>
                        </div>

                        <!-- LINHA 6: Senha (50%) + Confirma (50%) -->
                        <div class="form-group col-6">
                            <label class="form-label">Senha</label>
                            <div class="input-box">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="senha" class="form-control password-field" placeholder="Mín 6 dígitos" required>
                                <i class="fas fa-eye toggle-pass"></i>
                            </div>
                        </div>

                        <div class="form-group col-6">
                            <label class="form-label">Confirmar Senha</label>
                            <div class="input-box">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="confirma" class="form-control password-field" placeholder="Repita a senha" required>
                                <i class="fas fa-eye toggle-pass"></i>
                            </div>
                        </div>

                        <!-- RODAPÉ -->
                        <div class="actions-row col-12">
                            <button type="button" class="btn-back" onclick="window.location.href='login.php'">
                                <i class="fas fa-arrow-left"></i> Voltar
                            </button>
                            <button type="submit" id="btnRegistrar" class="btn-submit">
                                Criar Conta <i class="fas fa-check"></i>
                            </button>
                        </div>

                    </div>
                </form>
            </div>
        </div>
    </section>
    
    <script src="js/registro.js?v=<?php echo time(); ?>"></script>
</body>
</html>