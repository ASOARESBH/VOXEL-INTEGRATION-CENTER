<?php

namespace Voxel\IntegrationCenter\Middleware;

use Voxel\IntegrationCenter\Monitoring\LoggingService;
use Voxel\IntegrationCenter\Models\Log;
use Ramsey\Uuid\Uuid;

/**
 * Middleware de Logging — Captura logs de requisição
 * 
 * Intercepta requisições HTTP, gera correlação ID,
 * captura métricas de performance e registra logs
 * estruturados.
 */
class LoggingMiddleware
{
    private LoggingService $logger;
    private string $correlationId;
    private float $startTime;
    private int $startMemory;

    /**
     * Construtor
     * 
     * @param LoggingService $logger Serviço de logging
     */
    public function __construct(LoggingService $logger)
    {
        $this->logger = $logger;
        $this->startTime = microtime(true);
        $this->startMemory = memory_get_usage(true);
    }

    /**
     * Processar requisição (antes)
     * 
     * Gera ID de correlação, define contexto global
     * e inicia captura de métricas.
     * 
     * @return bool
     */
    public function before(): bool
    {
        // Gerar ou obter ID de correlação
        $this->correlationId = $_SERVER['HTTP_X_CORRELATION_ID'] ?? Uuid::uuid4()->toString();
        $this->logger->setCorrelationId($this->correlationId);

        // Adicionar contexto global
        $this->logger->addGlobalContext([
            'request_id' => $this->correlationId,
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN',
            'uri' => $_SERVER['REQUEST_URI'] ?? '/',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN',
            'referer' => $_SERVER['HTTP_REFERER'] ?? null,
        ]);

        // Armazenar em $_SERVER para acesso global
        $_SERVER['CORRELATION_ID'] = $this->correlationId;
        $_SERVER['REQUEST_START_TIME'] = $this->startTime;
        $_SERVER['REQUEST_START_MEMORY'] = $this->startMemory;

        // Log de início de requisição
        $this->logger->info('Request started', [
            'method' => $_SERVER['REQUEST_METHOD'],
            'uri' => $_SERVER['REQUEST_URI'],
            'ip' => $_SERVER['REMOTE_ADDR'],
        ]);

        return true;
    }

    /**
     * Processar requisição (depois)
     * 
     * Calcula métricas de performance, registra
     * resposta e persiste logs.
     * 
     * @param int $statusCode Código de status HTTP
     * @return void
     */
    public function after(int $statusCode = 200): void
    {
        // Calcular duração
        $duration = (microtime(true) - $this->startTime) * 1000;
        $memoryUsed = memory_get_usage(true) - $this->startMemory;

        // Log de conclusão de requisição
        $this->logger->info('Request completed', [
            'status' => $statusCode,
            'duration_ms' => round($duration, 2),
            'memory_used_bytes' => $memoryUsed,
        ]);

        // Log de performance se acima do limiar
        if ($duration > 1000) {
            $this->logger->performance(
                $_SERVER['REQUEST_URI'] ?? 'unknown',
                $duration,
                $statusCode >= 400 ? 'failure' : 'success',
                [
                    'method' => $_SERVER['REQUEST_METHOD'],
                    'status' => $statusCode,
                    'memory_used' => $memoryUsed,
                ]
            );
        }

        // Persistir log no banco de dados
        $this->persistLog($statusCode, $duration, $memoryUsed);

        // Flush de logs pendentes
        $this->logger->flush();
    }

    /**
     * Persistir log no banco de dados
     * 
     * @param int $statusCode Código de status HTTP
     * @param float $duration Duração em milissegundos
     * @param int $memoryUsed Memória usada em bytes
     * @return void
     */
    private function persistLog(int $statusCode, float $duration, int $memoryUsed): void
    {
        try {
            $logData = [
                'correlation_id' => $this->correlationId,
                'level' => $this->getLevelFromStatus($statusCode),
                'message' => sprintf(
                    '%s %s — %d',
                    $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN',
                    $_SERVER['REQUEST_URI'] ?? '/',
                    $statusCode
                ),
                'context' => json_encode([
                    'method' => $_SERVER['REQUEST_METHOD'],
                    'uri' => $_SERVER['REQUEST_URI'],
                    'query_string' => $_SERVER['QUERY_STRING'] ?? null,
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'],
                    'referer' => $_SERVER['HTTP_REFERER'] ?? null,
                ]),
                'user_id' => $_SERVER['AUTH_USER_ID'] ?? null,
                'tenant_id' => $_SERVER['AUTH_TENANT_ID'] ?? 1,
                'request_method' => $_SERVER['REQUEST_METHOD'] ?? null,
                'request_uri' => $_SERVER['REQUEST_URI'] ?? null,
                'request_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'response_status' => $statusCode,
                'duration_ms' => $duration,
                'memory_usage' => $memoryUsed,
            ];

            // Inserir no banco de dados
            \DB::insert('INSERT INTO logs (
                correlation_id, level, message, context, user_id, tenant_id,
                request_method, request_uri, request_ip, response_status,
                duration_ms, memory_usage
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $logData['correlation_id'],
                $logData['level'],
                $logData['message'],
                $logData['context'],
                $logData['user_id'],
                $logData['tenant_id'],
                $logData['request_method'],
                $logData['request_uri'],
                $logData['request_ip'],
                $logData['response_status'],
                $logData['duration_ms'],
                $logData['memory_usage'],
            ]);
        } catch (\Exception $e) {
            // Silenciosamente falhar se banco não estiver disponível
            error_log('Failed to persist log: ' . $e->getMessage());
        }
    }

    /**
     * Determinar nível de log baseado no status HTTP
     * 
     * @param int $statusCode Código de status HTTP
     * @return string
     */
    private function getLevelFromStatus(int $statusCode): string
    {
        if ($statusCode >= 500) {
            return 'ERROR';
        } elseif ($statusCode >= 400) {
            return 'WARNING';
        } elseif ($statusCode >= 300) {
            return 'INFO';
        }

        return 'INFO';
    }

    /**
     * Obter ID de correlação
     * 
     * @return string
     */
    public function getCorrelationId(): string
    {
        return $this->correlationId;
    }

    /**
     * Tratador de erro/exceção
     * 
     * @param \Throwable $throwable Exceção
     * @return void
     */
    public function handleException(\Throwable $throwable): void
    {
        $this->logger->error('Exception occurred', [
            'exception' => get_class($throwable),
            'message' => $throwable->getMessage(),
            'file' => $throwable->getFile(),
            'line' => $throwable->getLine(),
            'trace' => $throwable->getTraceAsString(),
        ]);

        $this->logger->flush();
    }
}
