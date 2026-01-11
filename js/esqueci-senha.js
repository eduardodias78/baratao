/**
 * Script de Recuperação de Senha
 * Arquivo: js/esqueci-senha.js
 * 
 * Gerencia o fluxo completo de recuperação de senha:
 * 1. Solicitar token via WhatsApp
 * 2. Confirmar token de 6 dígitos
 * 3. Criar nova senha
 * 4. Sucesso
 */

"use strict";

// ==================== VARIÁVEIS GLOBAIS ====================
let tokenAtual = '';
let timerInterval = null;
let tempoRestante = 600; // 10 minutos em segundos

// ==================== INICIALIZAÇÃO ====================
document.addEventListener('DOMContentLoaded', () => {
    console.log('🚀 Script de Recuperação de Senha inicializado');
    
    // Inicializar listeners
    inicializarListeners();
});

// ==================== FUNÇÃO: INICIALIZAR LISTENERS ====================
function inicializarListeners() {
    // Formatação de CPF
    const inputCPF = document.getElementById('cpf');
    if (inputCPF) {
        inputCPF.addEventListener('input', formatarCPF);
    }
    
    // Formulário de CPF
    const formCPF = document.getElementById('formCPF');
    if (formCPF) {
        formCPF.addEventListener('submit', solicitarToken);
    }
    
    // Inputs de token
    const tokenInputs = document.querySelectorAll('.token-input');
    tokenInputs.forEach((input, index) => {
        input.addEventListener('input', (e) => handleTokenInput(e, index, tokenInputs));
        input.addEventListener('keydown', (e) => handleTokenKeydown(e, index, tokenInputs));
        input.addEventListener('paste', (e) => handleTokenPaste(e, tokenInputs));
    });
    
    // Botão de confirmar token
    const btnConfirmarToken = document.getElementById('btnConfirmarToken');
    if (btnConfirmarToken) {
        btnConfirmarToken.addEventListener('click', confirmarToken);
    }
    
    // Input de nova senha
    const inputNovaSenha = document.getElementById('novaSenha');
    if (inputNovaSenha) {
        inputNovaSenha.addEventListener('input', verificarForcaSenha);
    }
    
    // Formulário de nova senha
    const formNovaSenha = document.getElementById('formNovaSenha');
    if (formNovaSenha) {
        formNovaSenha.addEventListener('submit', redefinirSenha);
    }
}

// ==================== FUNÇÃO: FORMATAR CPF ====================
function formatarCPF(e) {
    let value = e.target.value.replace(/\D/g, '');
    
    if (value.length > 11) {
        value = value.substring(0, 11);
    }
    
    if (value.length <= 3) {
        e.target.value = value;
    } else if (value.length <= 6) {
        e.target.value = value.substring(0, 3) + '.' + value.substring(3);
    } else if (value.length <= 9) {
        e.target.value = value.substring(0, 3) + '.' + value.substring(3, 6) + '.' + value.substring(6);
    } else {
        e.target.value = value.substring(0, 3) + '.' + value.substring(3, 6) + '.' + value.substring(6, 9) + '-' + value.substring(9);
    }
}

// ==================== FUNÇÃO: VALIDAR CPF ====================
function validarCPF(cpf) {
    // Remover formatação
    const cpfLimpo = cpf.replace(/\D/g, '');
    
    // Verificar se tem 11 dígitos
    if (cpfLimpo.length !== 11) {
        return false;
    }
    
    // Verificar se todos os dígitos são iguais
    if (/^(\d)\1{10}$/.test(cpfLimpo)) {
        return false;
    }
    
    // Validar dígitos verificadores
    let soma = 0;
    let resto = 0;
    
    // Primeira validação
    for (let i = 1; i <= 9; i++) {
        soma += parseInt(cpfLimpo.substring(i - 1, i)) * (11 - i);
    }
    
    resto = (soma * 10) % 11;
    if (resto === 10 || resto === 11) {
        resto = 0;
    }
    
    if (resto !== parseInt(cpfLimpo.substring(9, 10))) {
        return false;
    }
    
    // Segunda validação
    soma = 0;
    for (let i = 1; i <= 10; i++) {
        soma += parseInt(cpfLimpo.substring(i - 1, i)) * (12 - i);
    }
    
    resto = (soma * 10) % 11;
    if (resto === 10 || resto === 11) {
        resto = 0;
    }
    
    if (resto !== parseInt(cpfLimpo.substring(10, 11))) {
        return false;
    }
    
    return true;
}

// ==================== ETAPA 1: SOLICITAR TOKEN ====================
async function solicitarToken(e) {
    e.preventDefault();
    
    const cpf = document.getElementById('cpf').value;
    const btnSolicitarToken = document.getElementById('btnSolicitarToken');
    
    // Validar CPF
    if (!validarCPF(cpf)) {
        mostrarNotificacao('CPF inválido', 'error');
        return;
    }
    
    try {
        // Desabilitar botão
        btnSolicitarToken.disabled = true;
        btnSolicitarToken.innerHTML = '<span class="spinner"></span> Enviando...';
        
        console.log('📤 Solicitando token para CPF:', cpf);
        
        // Chamar API
        const response = await fetch('api/auth.php?acao=solicitar-reset-whatsapp', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `cpf=${encodeURIComponent(cpf)}`
        });
        
        console.log('📥 Resposta recebida:', response.status);
        
        const data = await response.json();
        console.log('📋 Dados:', data);
        
        if (data.success) {
            mostrarNotificacao(data.message, 'success');
            
            // Aguardar 1.5 segundos e ir para etapa 2
            setTimeout(() => {
                irParaEtapa(2);
                iniciarTimer();
            }, 1500);
        } else {
            mostrarNotificacao(data.message || 'Erro ao solicitar token', 'error');
            btnSolicitarToken.disabled = false;
            btnSolicitarToken.innerHTML = '<i class="fas fa-paper-plane"></i> Enviar Token por WhatsApp';
        }
        
    } catch (error) {
        console.error('❌ Erro:', error);
        mostrarNotificacao('Erro ao conectar com o servidor', 'error');
        btnSolicitarToken.disabled = false;
        btnSolicitarToken.innerHTML = '<i class="fas fa-paper-plane"></i> Enviar Token por WhatsApp';
    }
}

// ==================== ETAPA 2: CONFIRMAR TOKEN ====================
function handleTokenInput(e, index, tokenInputs) {
    // Permitir apenas números
    e.target.value = e.target.value.replace(/[^0-9]/g, '');
    
    // Marcar como preenchido
    if (e.target.value) {
        e.target.value = e.target.value.substring(0, 1); // Apenas 1 dígito
        e.target.classList.add('filled');
        
        // Auto-avançar para próximo input
        if (index < tokenInputs.length - 1) {
            tokenInputs[index + 1].focus();
        }
    } else {
        e.target.classList.remove('filled');
    }
    
    // Verificar se todos os inputs estão preenchidos
    verificarTokenCompleto();
}

function handleTokenKeydown(e, index, tokenInputs) {
    // Backspace: voltar para input anterior
    if (e.key === 'Backspace' && !e.target.value && index > 0) {
        tokenInputs[index - 1].focus();
    }
    
    // Seta direita: próximo input
    if (e.key === 'ArrowRight' && index < tokenInputs.length - 1) {
        tokenInputs[index + 1].focus();
    }
    
    // Seta esquerda: input anterior
    if (e.key === 'ArrowLeft' && index > 0) {
        tokenInputs[index - 1].focus();
    }
}

function handleTokenPaste(e, tokenInputs) {
    e.preventDefault();
    const paste = (e.clipboardData || window.clipboardData).getData('text');
    const numeros = paste.replace(/\D/g, '');
    
    // Distribuir números nos inputs
    for (let i = 0; i < numeros.length && i < tokenInputs.length; i++) {
        tokenInputs[i].value = numeros[i];
        tokenInputs[i].classList.add('filled');
    }
    
    verificarTokenCompleto();
    
    // Focar no último input preenchido
    if (numeros.length > 0) {
        tokenInputs[Math.min(numeros.length - 1, tokenInputs.length - 1)].focus();
    }
}

function verificarTokenCompleto() {
    const tokenInputs = document.querySelectorAll('.token-input');
    const todos = Array.from(tokenInputs).every(input => input.value);
    document.getElementById('btnConfirmarToken').disabled = !todos;
}

async function confirmarToken() {
    const tokenInputs = document.querySelectorAll('.token-input');
    const token = Array.from(tokenInputs).map(input => input.value).join('');
    const btnConfirmarToken = document.getElementById('btnConfirmarToken');
    
    if (token.length !== 6) {
        mostrarNotificacao('Token incompleto', 'error');
        return;
    }
    
    try {
        btnConfirmarToken.disabled = true;
        btnConfirmarToken.innerHTML = '<span class="spinner"></span> Confirmando...';
        
        console.log('📤 Confirmando token:', token);
        
        // Armazenar token para próxima etapa
        tokenAtual = token;
        
        mostrarNotificacao('Token confirmado com sucesso!', 'success');
        
        setTimeout(() => {
            irParaEtapa(3);
            limparTimer();
        }, 1500);
        
    } catch (error) {
        console.error('❌ Erro:', error);
        mostrarNotificacao('Erro ao confirmar token', 'error');
        btnConfirmarToken.disabled = false;
        btnConfirmarToken.innerHTML = '<i class="fas fa-check"></i> Confirmar Token';
    }
}

// ==================== ETAPA 3: NOVA SENHA ====================
function verificarForcaSenha(e) {
    const senha = e.target.value;
    
    // Verificar requisitos
    const temLength = senha.length >= 6;
    const temMaiuscula = /[A-Z]/.test(senha);
    const temNumero = /[0-9]/.test(senha);
    
    // Atualizar requisitos visuais
    atualizarRequisito('req-length', temLength);
    atualizarRequisito('req-upper', temMaiuscula);
    atualizarRequisito('req-number', temNumero);
    
    // Atualizar barra de força
    let forca = 0;
    if (temLength) forca++;
    if (temMaiuscula) forca++;
    if (temNumero) forca++;
    
    const strengthBar = document.getElementById('strengthBar');
    strengthBar.className = 'password-strength-bar';
    
    if (forca === 1) {
        strengthBar.classList.add('fraca');
    } else if (forca === 2) {
        strengthBar.classList.add('media');
    } else if (forca === 3) {
        strengthBar.classList.add('forte');
    }
}

function atualizarRequisito(id, atendido) {
    const elemento = document.getElementById(id);
    if (atendido) {
        elemento.classList.add('ok');
    } else {
        elemento.classList.remove('ok');
    }
}

async function redefinirSenha(e) {
    e.preventDefault();
    
    const novaSenha = document.getElementById('novaSenha').value;
    const confirmarSenha = document.getElementById('confirmarSenha').value;
    const btnResetarSenha = document.getElementById('btnResetarSenha');
    
    // Validações
    if (novaSenha.length < 6) {
        mostrarNotificacao('Senha deve ter no mínimo 6 caracteres', 'error');
        return;
    }
    
    if (novaSenha !== confirmarSenha) {
        mostrarNotificacao('As senhas não conferem', 'error');
        return;
    }
    
    if (!/[A-Z]/.test(novaSenha)) {
        mostrarNotificacao('Senha deve conter pelo menos 1 letra maiúscula', 'error');
        return;
    }
    
    if (!/[0-9]/.test(novaSenha)) {
        mostrarNotificacao('Senha deve conter pelo menos 1 número', 'error');
        return;
    }
    
    try {
        btnResetarSenha.disabled = true;
        btnResetarSenha.innerHTML = '<span class="spinner"></span> Redefinindo...';
        
        console.log('📤 Redefinindo senha...');
        
        // Chamar API
        const response = await fetch('api/auth.php?acao=validar-token-reset', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `token=${encodeURIComponent(tokenAtual)}&nova_senha=${encodeURIComponent(novaSenha)}&confirmar_senha=${encodeURIComponent(confirmarSenha)}`
        });
        
        console.log('📥 Resposta recebida:', response.status);
        
        const data = await response.json();
        console.log('📋 Dados:', data);
        
        if (data.success) {
            mostrarNotificacao(data.message, 'success');
            
            // Aguardar 1.5 segundos e ir para etapa 4 (sucesso)
            setTimeout(() => {
                irParaEtapa(4);
            }, 1500);
        } else {
            mostrarNotificacao(data.message || 'Erro ao redefinir senha', 'error');
            btnResetarSenha.disabled = false;
            btnResetarSenha.innerHTML = '<i class="fas fa-check-circle"></i> Redefinir Senha';
        }
        
    } catch (error) {
        console.error('❌ Erro:', error);
        mostrarNotificacao('Erro ao conectar com o servidor', 'error');
        btnResetarSenha.disabled = false;
        btnResetarSenha.innerHTML = '<i class="fas fa-check-circle"></i> Redefinir Senha';
    }
}

// ==================== TOGGLE PASSWORD ====================
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = event.target;
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// ==================== TIMER ====================
function iniciarTimer() {
    tempoRestante = 600; // 10 minutos
    
    timerInterval = setInterval(() => {
        tempoRestante--;
        
        const minutos = Math.floor(tempoRestante / 60);
        const segundos = tempoRestante % 60;
        
        const timerValue = document.getElementById('timerValue');
        if (timerValue) {
            timerValue.textContent = 
                `${String(minutos).padStart(2, '0')}:${String(segundos).padStart(2, '0')}`;
        }
        
        // Avisar quando faltam 2 minutos
        if (tempoRestante === 120) {
            const timer = document.getElementById('timer');
            if (timer) {
                timer.classList.add('warning');
            }
            mostrarNotificacao('⏰ Seu token expira em 2 minutos!', 'info');
        }
        
        // Expirar token
        if (tempoRestante <= 0) {
            clearInterval(timerInterval);
            mostrarNotificacao('Token expirado! Solicite um novo.', 'error');
            voltarEtapa1();
        }
    }, 1000);
}

function limparTimer() {
    if (timerInterval) {
        clearInterval(timerInterval);
    }
    const timer = document.getElementById('timer');
    if (timer) {
        timer.classList.remove('warning');
    }
}

// ==================== NAVEGAÇÃO ENTRE ETAPAS ====================
function irParaEtapa(numero) {
    // Esconder todas as etapas
    document.querySelectorAll('.etapa').forEach(etapa => {
        etapa.classList.remove('ativo');
    });
    
    // Mostrar etapa desejada
    const etapa = document.getElementById(`etapa${numero}`);
    if (etapa) {
        etapa.classList.add('ativo');
    }
    
    // Scroll para o topo
    const content = document.querySelector('.content');
    if (content) {
        content.scrollTop = 0;
    }
}

function voltarEtapa1() {
    limparTimer();
    
    // Limpar inputs
    const cpf = document.getElementById('cpf');
    if (cpf) cpf.value = '';
    
    const tokenInputs = document.querySelectorAll('.token-input');
    tokenInputs.forEach(input => {
        input.value = '';
        input.classList.remove('filled');
    });
    
    const novaSenha = document.getElementById('novaSenha');
    if (novaSenha) novaSenha.value = '';
    
    const confirmarSenha = document.getElementById('confirmarSenha');
    if (confirmarSenha) confirmarSenha.value = '';
    
    // Limpar requisitos
    document.querySelectorAll('.requirement').forEach(req => {
        req.classList.remove('ok');
    });
    const strengthBar = document.getElementById('strengthBar');
    if (strengthBar) {
        strengthBar.className = 'password-strength-bar';
    }
    
    irParaEtapa(1);
}

function voltarLogin() {
    window.location.href = 'login.php';
}

// ==================== NOTIFICAÇÕES ====================
function mostrarNotificacao(mensagem, tipo = 'info') {
    const notification = document.getElementById('notification');
    const notificationText = document.getElementById('notificationText');
    const icon = notification.querySelector('i');
    
    // Remover classes anteriores
    notification.className = 'notification show';
    
    // Adicionar classe de tipo
    notification.classList.add(`notification-${tipo}`);
    
    // Definir ícone
    let iconClass = 'fas fa-info-circle';
    if (tipo === 'success') {
        iconClass = 'fas fa-check-circle';
    } else if (tipo === 'error') {
        iconClass = 'fas fa-exclamation-circle';
    }
    
    icon.className = iconClass;
    notificationText.textContent = mensagem;
    
    console.log(`[${tipo.toUpperCase()}] ${mensagem}`);
    
    // Auto-esconder após 5 segundos
    setTimeout(() => {
        notification.classList.remove('show');
    }, 5000);
}