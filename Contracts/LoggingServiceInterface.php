<?php

namespace Voxel\IntegrationCenter\Contracts;

/**
 * Interface para o serviço de logging centralizado estruturado
 * 
 * Define o contrato para logging com suporte a contexto,
 * correlação de requisições, níveis de severidade e ingestão
 * em Elasticsearch.
 */
interface LoggingServiceInterface
{
    /**
     * Registrar mensagem de debug
     * 
     * @param string $message Mensagem de log
     * @param array $context Contexto adicional
     * @return void
     */
    public function debug(string $message, array $context = []): void;

    /**
     * Registrar mensagem informativa
     * 
     * @param string $message Mensagem de log
     * @param array $context Contexto adicional
     * @return void
     */
    public function info(string $message, array $context = []): void;

    /**
     * Registrar mensagem de aviso
     * 
     * @param string $message Mensagem de log
     * @param array $context Contexto adicional
     * @return void
     */
    public function warning(string $message, array $context = []): void;

    /**
     * Registrar mensagem de erro
     * 
     * @param string $message Mensagem de log
     * @param array $context Contexto adicional
     * @return void
     */
    public function error(string $message, array $context = []): void;

    /**
     * Registrar mensagem crítica
     * 
     * @param string $message Mensagem de log
     * @param array $context Contexto adicional
     * @return void
     */
    public function critical(string $message, array $context = []): void;

    /**
     * Registrar evento de auditoria
     * 
     * @param string $action Ação realizada
     * @param string $entity Entidade afetada
     * @param string $entityId ID da entidade
     * @param array $changes Mudanças realizadas
     * @param string $status Status (success/failure)
     * @return void
     */
    public function audit(
        string $action,
        string $entity,
        string $entityId,
        array $changes = [],
        string $status = 'success'
    ): void;

    /**
     * Registrar evento de segurança
     * 
     * @param string $eventType Tipo de evento (login, failed_auth, permission_denied, etc)
     * @param string $severity Severidade (low, medium, high, critical)
     * @param array $details Detalhes do evento
     * @return void
     */
    public function security(string $eventType, string $severity, array $details = []): void;

    /**
     * Registrar evento de performance
     * 
     * @param string $operation Operação realizada
     * @param float $duration Duração em milissegundos
     * @param string $status Status (success/failure)
     * @param array $metadata Metadados adicionais
     * @return void
     */
    public function performance(
        string $operation,
        float $duration,
        string $status = 'success',
        array $metadata = []
    ): void;

    /**
     * Definir ID de correlação para requisição
     * 
     * @param string $correlationId ID único da requisição
     * @return void
     */
    public function setCorrelationId(string $correlationId): void;

    /**
     * Obter ID de correlação atual
     * 
     * @return string|null
     */
    public function getCorrelationId(): ?string;

    /**
     * Adicionar contexto global (será incluído em todos os logs)
     * 
     * @param array $context Contexto global
     * @return void
     */
    public function addGlobalContext(array $context): void;

    /**
     * Obter contexto global
     * 
     * @return array
     */
    public function getGlobalContext(): array;

    /**
     * Limpar contexto global
     * 
     * @return void
     */
    public function clearGlobalContext(): void;

    /**
     * Flush de logs pendentes
     * 
     * @return void
     */
    public function flush(): void;
}
