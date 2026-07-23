<?php

namespace Voxel\IntegrationCenter\Monitoring;

use Voxel\IntegrationCenter\Contracts\LoggingServiceInterface;
use Ramsey\Uuid\Uuid;

/**
 * Logging Service — Serviço centralizado de logging estruturado
 * 
 * Implementa logging com suporte a contexto, correlação de requisições,
 * níveis de severidade e ingestão em Elasticsearch para observabilidade
 * centralizada.
 */
class LoggingService implements LoggingServiceInterface
{
    private string $correlationId;
    private array $globalContext = [];
    private array $logBuffer = [];
    private string $environment;
    private string $applicationName;
    private ?string $elasticsearchHost = null;
    private int $elasticsearchPort = 9200;
    private bool $bufferEnabled = true;
    private int $bufferSize = 100;

    /**
     * Níveis de log com prioridade
     */
    private const LOG_LEVELS = [
        'debug' => 100,
        'info' => 200,
        'notice' => 250,
        'warning' => 300,
        'error' => 400,
        'critical' => 500,
        'alert' => 550,
        'emergency' => 600,
    ];

    /**
     * Construtor
     * 
     * @param string $applicationName Nome da aplicação
     * @param string $environment Ambiente (development, staging, production)
     * @param string|null $elasticsearchHost Host do Elasticsearch
     * @param int $elasticsearchPort Porta do Elasticsearch
     */
    public function __construct(
        string $applicationName = 'VOXEL Integration Center',
        string $environment = 'development',
        ?string $elasticsearchHost = null,
        int $elasticsearchPort = 9200
    ) {
        $this->applicationName = $applicationName;
        $this->environment = $environment;
        $this->elasticsearchHost = $elasticsearchHost ?? $_ENV['ELASTICSEARCH_HOST'] ?? 'localhost';
        $this->elasticsearchPort = $elasticsearchPort;
        $this->correlationId = Uuid::uuid4()->toString();

        // Adicionar contexto global padrão
        $this->addGlobalContext([
            'application' => $this->applicationName,
            'environment' => $this->environment,
            'hostname' => gethostname(),
            'php_version' => PHP_VERSION,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    /**
     * {@inheritDoc}
     */
    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    /**
     * {@inheritDoc}
     */
    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    /**
     * {@inheritDoc}
     */
    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    /**
     * {@inheritDoc}
     */
    public function critical(string $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }

    /**
     * {@inheritDoc}
     */
    public function audit(
        string $action,
        string $entity,
        string $entityId,
        array $changes = [],
        string $status = 'success'
    ): void {
        $this->log('info', "Audit: {$action} on {$entity}", [
            'audit' => true,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'changes' => $changes,
            'status' => $status,
            'user_id' => $_SERVER['AUTH_USER_ID'] ?? null,
            'tenant_id' => $_SERVER['AUTH_TENANT_ID'] ?? null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function security(string $eventType, string $severity, array $details = []): void
    {
        $this->log('warning', "Security Event: {$eventType}", [
            'security' => true,
            'event_type' => $eventType,
            'severity' => $severity,
            'details' => $details,
            'user_id' => $_SERVER['AUTH_USER_ID'] ?? null,
            'tenant_id' => $_SERVER['AUTH_TENANT_ID'] ?? null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function performance(
        string $operation,
        float $duration,
        string $status = 'success',
        array $metadata = []
    ): void {
        $level = $duration > 1000 ? 'warning' : 'info';

        $this->log($level, "Performance: {$operation}", [
            'performance' => true,
            'operation' => $operation,
            'duration_ms' => $duration,
            'status' => $status,
            'metadata' => $metadata,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function setCorrelationId(string $correlationId): void
    {
        $this->correlationId = $correlationId;
    }

    /**
     * {@inheritDoc}
     */
    public function getCorrelationId(): ?string
    {
        return $this->correlationId;
    }

    /**
     * {@inheritDoc}
     */
    public function addGlobalContext(array $context): void
    {
        $this->globalContext = array_merge($this->globalContext, $context);
    }

    /**
     * {@inheritDoc}
     */
    public function getGlobalContext(): array
    {
        return $this->globalContext;
    }

    /**
     * {@inheritDoc}
     */
    public function clearGlobalContext(): void
    {
        $this->globalContext = [];
    }

    /**
     * {@inheritDoc}
     */
    public function flush(): void
    {
        if (empty($this->logBuffer)) {
            return;
        }

        $this->sendToElasticsearch($this->logBuffer);
        $this->logBuffer = [];
    }

    /**
     * Registrar log estruturado
     * 
     * @param string $level Nível de log
     * @param string $message Mensagem
     * @param array $context Contexto
     * @return void
     */
    private function log(string $level, string $message, array $context = []): void
    {
        // Construir entrada de log estruturada
        $logEntry = [
            'timestamp' => date('c'),
            'level' => strtoupper($level),
            'level_priority' => self::LOG_LEVELS[$level] ?? 200,
            'message' => $message,
            'correlation_id' => $this->correlationId,
            'context' => $context,
            'global_context' => $this->globalContext,
            'request' => [
                'method' => $_SERVER['REQUEST_METHOD'] ?? null,
                'uri' => $_SERVER['REQUEST_URI'] ?? null,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            ],
            'process' => [
                'pid' => getmypid(),
                'memory_usage' => memory_get_usage(true),
                'memory_peak' => memory_get_peak_usage(true),
            ],
        ];

        // Escrever em arquivo local
        $this->writeToFile($logEntry);

        // Adicionar ao buffer para Elasticsearch
        if ($this->bufferEnabled) {
            $this->logBuffer[] = $logEntry;

            // Enviar se buffer está cheio
            if (count($this->logBuffer) >= $this->bufferSize) {
                $this->flush();
            }
        } else {
            // Enviar imediatamente
            $this->sendToElasticsearch([$logEntry]);
        }
    }

    /**
     * Escrever log em arquivo
     * 
     * @param array $logEntry Entrada de log
     * @return void
     */
    private function writeToFile(array $logEntry): void
    {
        $logDir = __DIR__ . '/../storage/logs';

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $filename = $logDir . '/' . date('Y-m-d') . '.log';
        $line = json_encode($logEntry) . "\n";

        file_put_contents($filename, $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * Enviar logs para Elasticsearch
     * 
     * @param array $logEntries Entradas de log
     * @return void
     */
    private function sendToElasticsearch(array $logEntries): void
    {
        if (!$this->elasticsearchHost) {
            return;
        }

        try {
            $indexName = 'voxel-logs-' . date('Y.m.d');
            $bulkData = '';

            foreach ($logEntries as $entry) {
                // Metadados do documento
                $metadata = json_encode([
                    'index' => [
                        '_index' => $indexName,
                        '_type' => '_doc',
                    ],
                ]);

                // Documento
                $document = json_encode($entry);

                $bulkData .= "{$metadata}\n{$document}\n";
            }

            // Enviar para Elasticsearch
            $url = "http://{$this->elasticsearchHost}:{$this->elasticsearchPort}/_bulk";

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_POSTFIELDS, $bulkData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-ndjson']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);

            $response = curl_exec($ch);
            curl_close($ch);

            // Não fazer nada com a resposta para não bloquear a aplicação
        } catch (\Exception $e) {
            // Silenciosamente falhar se Elasticsearch não estiver disponível
        }
    }

    /**
     * Destrutor — flush de logs pendentes
     */
    public function __destruct()
    {
        $this->flush();
    }
}
