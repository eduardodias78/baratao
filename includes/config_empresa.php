<?php
/**
 * CONFIGURAÇÃO DA EMPRESA (WHITE LABEL)
 * Arquivo: includes/config_empresa.php
 * Versão: 20.2 - Alinhado com SQL Real
 */

if (!defined('BASE_DIR')) define('BASE_DIR', dirname(__DIR__));
require_once BASE_DIR . '/config/database.php';

// 1. Inicialização Padrão (Isso evita o erro "Undefined array key")
$empresaConfig = [
    'nome' => 'Baratão Assados',
    'logo' => 'img/logo_padrao.png',
    'instagram' => '',
    'facebook' => '',
    'telefone' => '', // Usado para o Link do WhatsApp no Login
    'whatsapp' => '', // Campo específico do banco
    'endereco' => '',
    'pluscode' => ''
];

try {
    global $pdo;
    if ($pdo) {
        // 2. Query Exata baseada no seu SQL Dump
        $sql = "SELECT 
                    nome_fantasia, 
                    logo_url, 
                    instagram, 
                    facebook, 
                    telefone, 
                    whatsapp, 
                    endereco, 
                    pluscode 
                FROM empresa LIMIT 1";
        
        $stmt = $pdo->query($sql);
        $dados = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($dados) {
            // Mapeamento Direto
            $empresaConfig['nome'] = $dados['nome_fantasia'] ?? $empresaConfig['nome'];
            
            if (!empty($dados['logo_url'])) {
                $empresaConfig['logo'] = $dados['logo_url'];
            }
            
            $empresaConfig['instagram'] = $dados['instagram'] ?? '';
            $empresaConfig['facebook'] = $dados['facebook'] ?? '';
            $empresaConfig['endereco'] = $dados['endereco'] ?? '';
            $empresaConfig['pluscode'] = $dados['pluscode'] ?? '';
            
            // LÓGICA INTELIGENTE PARA O WHATSAPP:
            // Se tiver o campo 'whatsapp' preenchido, usa ele.
            // Se não, usa o campo 'telefone'.
            // Isso garante que o botão do Login sempre tenha um número.
            $empresaConfig['telefone'] = !empty($dados['whatsapp']) ? $dados['whatsapp'] : ($dados['telefone'] ?? '');
        }
    }
} catch (Exception $e) {
    // Log silencioso em caso de erro no banco
    if (function_exists('log_message')) {
        log_message('ERROR', "Config Empresa: " . $e->getMessage());
    }
}

// --- FUNÇÕES AUXILIARES (Helpers) ---

if (!function_exists('getWhatsappLink')) {
    function getWhatsappLink($numero) {
        if (empty($numero)) return '#';
        $num = preg_replace('/[^0-9]/', '', $numero);
        // Adiciona 55 se for número BR sem DDI (ex: 62999999999 -> 5562999999999)
        if (strlen($num) >= 10 && strlen($num) <= 11) {
            $num = '55' . $num;
        }
        return "https://wa.me/{$num}";
    }
}

if (!function_exists('gerarLinkMaps')) {
    function gerarLinkMaps($plusCode) {
        if (empty($plusCode)) return '#';
        // Gera link de busca do Google Maps
        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode($plusCode);
    }
}
?>