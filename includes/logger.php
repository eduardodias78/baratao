<?php

/**
 * logger.php
 *
 * Sistema de Logging robusto para a aplicação.
 *
 * Requisitos atendidos:
 * 1. CLASSE LOGGER com propriedades PÚBLICAS ou PROTEGIDAS (não privadas).
 * 2. CONSTANTES DE NÍVEL.
 * 3. MÉTODOS ESTÁTICOS para logging e configuração.
 * 4. MÉTODOS PRIVADOS para rotação, formatação e nome de nível.
 * 5. FUNÇÃO HELPER GLOBAL `log_message()`.
 * 6. CARACTERÍSTICAS: Cria diretório logs/, rotação automática, bloqueio de arquivo, timestamp, contexto JSON.
 * 7. FORMATO DE LOG específico.
 * 8. SEGURANÇA: Validação, tratamento de erros, criação segura de diretórios, comentários detalhados.
 */

class Logger
{
    // 1. Propriedades protegidas (estáticas)
    protected static string $logFile;
    protected static int $minLogLevel;
    protected static int $maxFileSize;
    protected static int $maxRotatedFiles;

    // 2. Constantes de Nível
    public const DEBUG    = 100;
    public const INFO     = 200;
    public const WARNING  = 300;
    public const ERROR    = 400;
    public const CRITICAL = 500;

    // Mapeamento de níveis para nomes (para formatação)
    protected static array $levelNames = [
        self::DEBUG    => 'DEBUG',
        self::INFO     => 'INFO',
        self::WARNING  => 'WARNING',
        self::ERROR    => 'ERROR',
        self::CRITICAL => 'CRITICAL',
    ];

    // Mapeamento de nomes para níveis (para setMinLogLevel)
    protected static array $levelValues = [
        'DEBUG'    => self::DEBUG,
        'INFO'     => self::INFO,
        'WARNING'  => self::WARNING,
        'ERROR'    => self::ERROR,
        'CRITICAL' => self::CRITICAL,
    ];

    /**
     * Inicializa as propriedades padrão do Logger.
     * Chamado automaticamente na primeira configuração ou uso.
     */
    protected static function initializeDefaults(): void
    {
        if (!isset(self::$logFile)) {
            self::$logFile = __DIR__ . '/../logs/app.log';
        }
        if (!isset(self::$minLogLevel)) {
            self::$minLogLevel = self::INFO;
        }
        if (!isset(self::$maxFileSize)) {
            self::$maxFileSize = 5242880; // 5 MB
        }
        if (!isset(self::$maxRotatedFiles)) {
            self::$maxRotatedFiles = 4; // app.log + 4 arquivos rotacionados = 5 arquivos no total
        }
    }

    /**
     * 3. Define o caminho completo do arquivo de log.
     * Garante que o diretório de logs exista.
     *
     * @param string $path O caminho completo para o arquivo de log.
     */
    public static function setLogFile(string $path): void
    {
        self::initializeDefaults();
        self::$logFile = $path;
        $logDir = dirname(self::$logFile);

        if (!is_dir($logDir)) {
            try {
                // 8. Criação segura de diretórios
                if (!mkdir($logDir, 0775, true) && !is_dir($logDir)) {
                    error_log("Logger: Falha ao criar diretório de logs: {$logDir}");
                }
            } catch (Exception $e) {
                error_log("Logger: Exceção ao criar diretório de logs: {$logDir} - " . $e->getMessage());
            }
        }
    }

    /**
     * 3. Define o nível mínimo de log a ser registrado.
     * Mensagens com nível abaixo deste não serão escritas.
     *
     * @param string|int $level O nível mínimo de log (ex: 'INFO' ou Logger::INFO).
     */
    public static function setMinLogLevel(string|int $level): void
    {
        self::initializeDefaults();
        if (is_string($level)) {
            $level = strtoupper($level);
            if (isset(self::$levelValues[$level])) {
                self::$minLogLevel = self::$levelValues[$level];
            } else {
                error_log("Logger: Nível de log inválido fornecido: {$level}. Usando padrão INFO.");
                self::$minLogLevel = self::INFO;
            }
        } elseif (is_int($level) && in_array($level, self::$levelValues)) {
            self::$minLogLevel = $level;
        } else {
            error_log("Logger: Nível de log inválido fornecido: {$level}. Usando padrão INFO.");
            self::$minLogLevel = self::INFO;
        }
    }

    /**
     * 3. Define o tamanho máximo do arquivo de log em bytes antes da rotação.
     *
     * @param int $size O tamanho máximo em bytes.
     */
    public static function setMaxFileSize(int $size): void
    {
        self::initializeDefaults();
        if ($size > 0) {
            self::$maxFileSize = $size;
        } else {
            error_log("Logger: Tamanho máximo de arquivo inválido: {$size}. Usando padrão 5MB.");
        }
    }

    /**
     * 3. Define o número máximo de arquivos de log rotacionados a serem mantidos.
     *
     * @param int $count O número máximo de arquivos rotacionados.
     */
    public static function setMaxRotatedFiles(int $count): void
    {
        self::initializeDefaults();
        if ($count >= 0) {
            self::$maxRotatedFiles = $count;
        } else {
            error_log("Logger: Número de arquivos rotacionados inválido: {$count}. Usando padrão 4.");
        }
    }

    /**
     * 3. Registra uma mensagem de depuração (DEBUG).
     *
     * @param string $message A mensagem de log.
     * @param array $context Dados adicionais para o log.
     */
    public static function debug(string $message, array $context = []): void
    {
        self::log(self::DEBUG, $message, $context);
    }

    /**
     * 3. Registra uma mensagem informativa (INFO).
     *
     * @param string $message A mensagem de log.
     * @param array $context Dados adicionais para o log.
     */
    public static function info(string $message, array $context = []): void
    {
        self::log(self::INFO, $message, $context);
    }

    /**
     * 3. Registra uma mensagem de aviso (WARNING).
     *
     * @param string $message A mensagem de log.
     * @param array $context Dados adicionais para o log.
     */
    public static function warning(string $message, array $context = []): void
    {
        self::log(self::WARNING, $message, $context);
    }

    /**
     * 3. Registra uma mensagem de erro (ERROR).
     *
     * @param string $message A mensagem de log.
     * @param array $context Dados adicionais para o log.
     */
    public static function error(string $message, array $context = []): void
    {
        self::log(self::ERROR, $message, $context);
    }

    /**
     * 3. Registra uma mensagem crítica (CRITICAL).
     *
     * @param string $message A mensagem de log.
     * @param array $context Dados adicionais para o log.
     */
    public static function critical(string $message, array $context = []): void
    {
        self::log(self::CRITICAL, $message, $context);
    }

    /**
     * 3. Método principal para registrar mensagens de log.
     *
     * @param string|int $level O nível da mensagem de log.
     * @param string $message A mensagem de log.
     * @param array $context Dados adicionais para o log.
     */
    public static function log(string|int $level, string $message, array $context = []): void
    {
        self::initializeDefaults();

        // Converte o nível de string para int se necessário
        if (is_string($level)) {
            $level = strtoupper($level);
            $level = self::$levelValues[$level] ?? self::INFO; // Padrão INFO se inválido
        }

        // 8. Validação de nível de log
        if ($level < self::$minLogLevel) {
            return; // Não registra se o nível for menor que o mínimo configurado
        }

        $logFilePath = self::$logFile;
        $logDir = dirname($logFilePath);

        // Garante que o diretório exista (redundante, mas seguro)
        if (!is_dir($logDir)) {
            try {
                if (!mkdir($logDir, 0775, true) && !is_dir($logDir)) {
                    error_log("Logger: Falha ao criar diretório de logs em log(): {$logDir}");
                    return;
                }
            } catch (Exception $e) {
                error_log("Logger: Exceção ao criar diretório de logs em log(): {$logDir} - " . $e->getMessage());
                return;
            }
        }

        // 8. Tratamento de erros e bloqueio de arquivo
        $fileHandle = @fopen($logFilePath, 'a'); // @ para suprimir warnings
        if (!$fileHandle) {
            error_log("Logger: Falha ao abrir arquivo de log para escrita: {$logFilePath}");
            return;
        }

        try {
            if (flock($fileHandle, LOCK_EX)) { // 6. Bloqueio de arquivo
                // 6. Rotação automática de arquivos
                if (filesize($logFilePath) > self::$maxFileSize) {
                    self::rotateLogFile();
                }

                $formattedMessage = self::formatMessage($level, $message, $context);
                fwrite($fileHandle, $formattedMessage . PHP_EOL);
                flock($fileHandle, LOCK_UN); // Libera o bloqueio
            } else {
                error_log("Logger: Falha ao obter bloqueio exclusivo para o arquivo de log: {$logFilePath}");
            }
        } catch (Exception $e) {
            error_log("Logger: Exceção durante a escrita no log: " . $e->getMessage());
        } finally {
            fclose($fileHandle);
        }
    }

    /**
     * 4. Rotaciona os arquivos de log quando o arquivo principal atinge o tamanho máximo.
     */
    protected static function rotateLogFile(): void
    {
        $logFilePath = self::$logFile;

        // Remove o arquivo mais antigo se o limite for atingido
        $oldestRotatedFile = $logFilePath . '.' . self::$maxRotatedFiles;
        if (file_exists($oldestRotatedFile)) {
            @unlink($oldestRotatedFile); // @ para suprimir warnings se o arquivo não puder ser removido
        }

        // Renomeia os arquivos existentes (ex: app.log.3 -> app.log.4)
        for ($i = self::$maxRotatedFiles - 1; $i >= 1; $i--) {
            $source = $logFilePath . '.' . $i;
            $destination = $logFilePath . '.' . ($i + 1);
            if (file_exists($source)) {
                @rename($source, $destination);
            }
        }

        // Renomeia o arquivo principal para o primeiro arquivo rotacionado (app.log -> app.log.1)
        if (file_exists($logFilePath)) {
            @rename($logFilePath, $logFilePath . '.1');
        }
    }

    /**
     * 4. Formata a mensagem de log de acordo com o padrão definido.
     *
     * @param int $level O nível da mensagem de log.
     * @param string $message A mensagem de log.
     * @param array $context Dados adicionais para o log.
     * @return string A mensagem de log formatada.
     */
    protected static function formatMessage(int $level, string $message, array $context = []): string
    {
        // 6. Timestamp em cada mensagem
        $timestamp = date('Y-m-d H:i:s');
        // 4. Retorna nome do nível
        $levelName = self::getLevelName($level);
        // 6. Contexto em JSON
        $contextString = $context ? ' | ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';

        // 7. Formato de Log: [2026-01-11 02:30:45] [INFO] Mensagem aqui | {"user_id":1,"tipo":"Funcionario"}
        return "[{$timestamp}] [{$levelName}] {$message}{$contextString}";
    }

    /**
     * 4. Retorna o nome do nível de log correspondente ao valor inteiro.
     *
     * @param int $level O valor inteiro do nível de log.
     * @return string O nome do nível de log.
     */
    protected static function getLevelName(int $level): string
    {
        return self::$levelNames[$level] ?? 'UNKNOWN';
    }
}

// 5. FUNÇÃO HELPER GLOBAL
if (!function_exists('log_message')) {
    /**
     * Função helper global para registrar mensagens de log.
     *
     * @param string|int $level O nível da mensagem de log (ex: 'INFO' ou Logger::INFO).
     * @param string $message A mensagem de log.
     * @param array $context Dados adicionais para o log.
     */
    function log_message(string|int $level, string $message, array $context = []): void
    {
        Logger::log($level, $message, $context);
    }
}

// Configurações padrão iniciais (podem ser sobrescritas em qualquer lugar do código)
Logger::setLogFile(__DIR__ . '/../logs/app.log');
Logger::setMinLogLevel(Logger::INFO);
Logger::setMaxFileSize(5 * 1024 * 1024); // 5 MB
Logger::setMaxRotatedFiles(4); // app.log + 4 rotacionados = 5 arquivos no total