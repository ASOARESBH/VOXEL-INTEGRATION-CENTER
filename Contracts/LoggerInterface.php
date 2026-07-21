<?php

namespace Voxel\IntegrationCenter\Contracts;

/**
 * Interface para o serviço de logging centralizado
 * 
 * Define o contrato para logging estruturado com correlação
 * de requisições e integração com ELK Stack.
 */
interface LoggerInterface
{
    /**
     * Log de informação
     * 
     * @param string $message Mensagem
     * @param array $context Contexto adicional
     * @return void
     */
    public function info(string $message, array $context = []): void;

    /**
     * Log de debug
     * 
     * @param string $message Mensagem
     * @param array $context Contexto adicional
     * @return void
     */
    public function debug(string $message, array $context = []): void;

    /**
     * Log de warning
     * 
     * @param string $message Mensagem
     * @param array $context Contexto adicional
     * @return void
     */
    public function warning(string $message, array $context = []): void;

    /**
     * Log de erro
     * 
     * @param string $message Mensagem
     * @param array $context Contexto adicional
     * @return void
     */
    public function error(string $message, array $context = []): void;

    /**
     * Log de erro crítico
     * 
     * @param string $message Mensagem
     * @param array $context Contexto adicional
     * @return void
     */
    public function critical(string $message, array $context = []): void;

    /**
     * Log de alerta
     * 
     * @param string $message Mensagem
     * @param array $context Contexto adicional
     * @return void
     */
    public function alert(string $message, array $context = []): void;

    /**
     * Log de emergência
     * 
     * @param string $message Mensagem
     * @param array $context Contexto adicional
     * @return void
     */
    public function emergency(string $message, array $context = []): void;

    /**
     * Definir trace ID para correlação
     * 
     * @param string $traceId ID único da requisição
     * @return void
     */
    public function setTraceId(string $traceId): void;

    /**
     * Obter trace ID atual
     * 
     * @return string|null
     */
    public function getTraceId(): ?string;

    /**
     * Definir contexto global
     * 
     * @param array $context Contexto
     * @return void
     */
    public function setContext(array $context): void;

    /**
     * Adicionar contexto
     * 
     * @param string $key Chave
     * @param mixed $value Valor
     * @return void
     */
    public function addContext(string $key, $value): void;
}
