<?php
/**
 * Serviço de Envio de WhatsApp (Integração com Evolution API)
 * Arquivo: includes/WhatsAppService.php
 * Versão: 1.0
 */

class WhatsAppService {
    // URL da sua API na SaveinCloud (Ex: https://api-zap.saveincloud.net.br)
    // DICA: Em produção, mova isso para o banco de dados (tabela config_api) ou .env
    private $apiUrl = 'https://SEU-ENDERECO-NA-SAVEINCLOUD.net.br'; 
    private $apiKey = 'SEU-TOKEN-GLOBAL-DA-API'; 
    private $instanceName = 'BarataoBot'; // Nome da instância criada na Evolution

    /**
     * Envia mensagem de texto
     * @param string $numero Telefone (com ou sem 55)
     * @param string $texto Mensagem
     * @return bool|array Retorna array da resposta ou false em caso de erro
     */
    public function enviarMensagem($numero, $texto) {
        // Se a URL não estiver configurada, retorna false para usar o fallback (link)
        if (strpos($this->apiUrl, 'SEU-ENDERECO') !== false) {
            return false;
        }

        // Formata número para o padrão da API (55 + DDD + Numero)
        $numero = preg_replace('/[^0-9]/', '', $numero);
        if (strlen($numero) >= 10 && strlen($numero) <= 11) {
            $numero = '55' . $numero;
        }

        // Endpoint da Evolution API v1.6+ (Send Text)
        $endpoint = "/message/sendText/{$this->instanceName}";
        
        $payload = [
            'number' => $numero,
            'options' => [
                'delay' => 1200, // Delay natural (1.2s)
                'presence' => 'composing',
                'linkPreview' => false
            ],
            'textMessage' => [
                'text' => $texto
            ]
        ];

        return $this->fazerRequisicao($endpoint, $payload);
    }

    /**
     * Executa a requisição CURL
     */
    private function fazerRequisicao($endpoint, $data) {
        $url = rtrim($this->apiUrl, '/') . $endpoint;
        
        $headers = [
            'Content-Type: application/json',
            'apikey: ' . $this->apiKey
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8); // Timeout curto (8s) para não travar o PHP
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);

        if ($error) {
            // Log silencioso para não expor erro ao usuário
            if (function_exists('Logger::error')) {
                Logger::error("Erro CURL WhatsApp: $error");
            } else {
                error_log("Erro CURL WhatsApp: $error");
            }
            return false;
        }

        if ($httpCode >= 200 && $httpCode < 300) {
            return json_decode($response, true);
        } else {
            error_log("Erro API WhatsApp ($httpCode): $response");
            return false;
        }
    }
}
?>