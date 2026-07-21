<?php

namespace Voxel\IntegrationCenter\Contracts;

/**
 * Interface para eventos do Integration Center
 * 
 * Define o contrato que todos os eventos devem implementar
 * para garantir consistência no barramento de eventos.
 */
interface EventInterface
{
    /**
     * Obter tipo do evento
     * 
     * @return string Ex: 'study.created', 'laudo.signed'
     */
    public function getEventType(): string;

    /**
     * Obter ID do agregado
     * 
     * @return string UUID do agregado
     */
    public function getAggregateId(): string;

    /**
     * Obter tipo do agregado
     * 
     * @return string Ex: 'study', 'laudo', 'payment'
     */
    public function getAggregateType(): string;

    /**
     * Obter payload do evento
     * 
     * @return array Dados do evento
     */
    public function getPayload(): array;

    /**
     * Obter timestamp do evento
     * 
     * @return \DateTime
     */
    public function getTimestamp(): \DateTime;

    /**
     * Obter ID do tenant
     * 
     * @return int|string
     */
    public function getTenantId();

    /**
     * Obter ID do usuário que disparou o evento
     * 
     * @return int|string|null
     */
    public function getUserId();

    /**
     * Obter ID único do evento
     * 
     * @return string UUID
     */
    public function getEventId(): string;

    /**
     * Obter versão do evento
     * 
     * @return int
     */
    public function getVersion(): int;

    /**
     * Converter evento para array
     * 
     * @return array
     */
    public function toArray(): array;

    /**
     * Converter evento para JSON
     * 
     * @return string
     */
    public function toJson(): string;
}
