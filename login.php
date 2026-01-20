<?php
/**
 * TELA DE LOGIN
 * Versão: 20.0 - White Label
 */
define('BASE_DIR', __DIR__);
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/config_empresa.php'; // Dados da Empresa

if (estaAutenticado()) { header('Location: dashboard.php'); exit; }

// Dados Visuais
$nomeEmpresa = htmlspecialchars($empresaConfig['nome']);
$logoEmpresa = $empresaConfig['logo'];
$linkMaps = gerarLinkMaps($empresaConfig['pluscode']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - <?php echo $nomeEmpresa; ?></title>
    <link rel="stylesheet" href="css/style_login.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="background-animation"></div>

    <section class="principal">
        <div class="container">
            <div class="logo-area">
                <?php if (!empty($logoEmpresa)): ?>
                    <img src="<?php echo $logoEmpresa; ?>" alt="Logo" style="height:80px; width:80px; border-radius:50%; object-fit:cover; margin-bottom:15px;" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="logo-icon" style="display:none;"><i class="fas fa-fire"></i></div>
                <?php else: ?>
                    <div class="logo-icon"><i class="fas fa-fire"></i></div>
                <?php endif; ?>
                <h1 class="brand-name"><?php echo $nomeEmpresa; ?></h1>
            </div>

            <div class="login-card">
                <h2>Bem-vindo!</h2>
                <p class="subtitle">Faça login para continuar</p>

                <form class="formulario" id="loginForm">
                    <div class="input-group">
                        <div class="input-wrapper">
                            <i class="fas fa-user icon-input"></i>
                            <input type="text" id="cpf" placeholder="Seu CPF" inputmode="numeric" maxlength="14" required>
                        </div>
                    </div>
                    <div class="input-group">
                        <div class="input-wrapper">
                            <i class="fas fa-lock icon-input"></i>
                            <input type="password" id="senha" placeholder="Sua Senha" required>
                            <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                        </div>
                    </div>

                    <div class="forgot-password">
                        <a href="esqueci-senha.php" id="linkEsqueceuSenha">Esqueceu a senha?</a>
                    </div>

                    <button type="submit" id="loginBtn" class="btn-login">
                        <span>Entrar</span> <i class="fas fa-arrow-right"></i>
                    </button>

                    <div class="divider"><span>ou</span></div>

                    <button type="button" class="btn-register" onclick="window.location.href='registro.php'">
                        <i class="fas fa-user-plus"></i> Criar conta
                    </button>
                </form>
            </div>
        </div>

        <div class="contatos-section">
            <p class="contatos-title">Onde nos encontrar</p>
            <div class="contatos">
                <?php if($empresaConfig['instagram']): ?>
                    <a href="https://instagram.com/<?php echo str_replace('@','',$empresaConfig['instagram']); ?>" target="_blank" class="social-link instagram"><i class="fab fa-instagram"></i> <span>Instagram</span></a>
                <?php endif; ?>
                <?php if($empresaConfig['telefone']): ?>
                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/','',$empresaConfig['telefone']); ?>" target="_blank" class="social-link whatsapp"><i class="fab fa-whatsapp"></i> <span>WhatsApp</span></a>
                <?php endif; ?>
                <?php if(!empty($linkMaps) && $linkMaps !== '#'): ?>
                    <a href="<?php echo $linkMaps; ?>" target="_blank" class="social-link location"><i class="fas fa-map-marker-alt"></i> <span>Localização</span></a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <script src="js/login.js"></script>
</body>
</html>