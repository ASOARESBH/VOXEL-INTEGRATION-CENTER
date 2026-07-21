<?php

namespace Voxel\IntegrationCenter\Core;

/**
 * Circuit Breaker para proteção contra falhas em cascata
 * 
 * Implementa o padrão Circuit Breaker para proteger chamadas
 * a serviços externos contra falhas em cascata.
 */
class CircuitBreaker
{
    private string $name;
    private string $state = 'closed'; // closed, open, half-open
    private int $failureCount = 0;
    private int $successCount = 0;
    private int $failureThreshold = 5;
    private int $successThreshold = 2;
    private int $timeout = 60; // segundos
    private \DateTime $lastFailureTime;
    private array $cache = [];

    /**
     * Construtor
     * 
     * @param string $name Nome do circuit breaker
     * @param int $failureThreshold Limite de falhas antes de abrir
     * @param int $successThreshold Limite de sucessos para fechar
     * @param int $timeout Tempo em segundos antes de tentar half-open
     */
    public function __construct(
        string $name,
        int $failureThreshold = 5,
        int $successThreshold = 2,
        int $timeout = 60
    ) {
        $this->name = $name;
        $this->failureThreshold = $failureThreshold;
        $this->successThreshold = $successThreshold;
        $this->timeout = $timeout;
    }

    /**
     * Executar função com proteção de circuit breaker
     * 
     * @param callable $function Função a executar
     * @param callable|null $fallback Função de fallback se circuit aberto
     * @return mixed Resultado da função ou fallback
     * @throws \Exception Se circuit aberto e sem fallback
     */
    public function call(callable $function, callable $fallback = null)
    {
        if ($this->state === 'open') {
            if ($this->shouldAttemptReset()) {
                $this->state = 'half-open';
                $this->successCount = 0;
            } else {
                if ($fallback) {
                    return $fallback();
                }
                throw new \Exception("Circuit breaker '{$this->name}' is open");
            }
        }

        try {
            $result = $function();
            $this->recordSuccess();
            return $result;
        } catch (\Exception $e) {
            $this->recordFailure();
            throw $e;
        }
    }

    /**
     * Registrar sucesso
     * 
     * @return void
     */
    private function recordSuccess(): void
    {
        $this->failureCount = 0;

        if ($this->state === 'half-open') {
            $this->successCount++;

            if ($this->successCount >= $this->successThreshold) {
                $this->state = 'closed';
                $this->successCount = 0;
            }
        }
    }

    /**
     * Registrar falha
     * 
     * @return void
     */
    private function recordFailure(): void
    {
        $this->failureCount++;
        $this->lastFailureTime = new \DateTime();

        if ($this->failureCount >= $this->failureThreshold) {
            $this->state = 'open';
        }

        if ($this->state === 'half-open') {
            $this->state = 'open';
            $this->successCount = 0;
        }
    }

    /**
     * Verificar se deve tentar reset
     * 
     * @return bool
     */
    private function shouldAttemptReset(): bool
    {
        if (!isset($this->lastFailureTime)) {
            return true;
        }

        $now = new \DateTime();
        $diff = $now->getTimestamp() - $this->lastFailureTime->getTimestamp();

        return $diff >= $this->timeout;
    }

    /**
     * Obter estado atual
     * 
     * @return string 'closed', 'open' ou 'half-open'
     */
    public function getState(): string
    {
        return $this->state;
    }

    /**
     * Obter contagem de falhas
     * 
     * @return int
     */
    public function getFailureCount(): int
    {
        return $this->failureCount;
    }

    /**
     * Obter contagem de sucessos
     * 
     * @return int
     */
    public function getSuccessCount(): int
    {
        return $this->successCount;
    }

    /**
     * Resetar circuit breaker
     * 
     * @return void
     */
    public function reset(): void
    {
        $this->state = 'closed';
        $this->failureCount = 0;
        $this->successCount = 0;
    }

    /**
     * Obter status
     * 
     * @return array
     */
    public function getStatus(): array
    {
        return [
            'name' => $this->name,
            'state' => $this->state,
            'failure_count' => $this->failureCount,
            'success_count' => $this->successCount,
            'failure_threshold' => $this->failureThreshold,
            'success_threshold' => $this->successThreshold,
            'timeout' => $this->timeout,
            'last_failure_time' => $this->lastFailureTime?->format('Y-m-d H:i:s'),
        ];
    }
}
