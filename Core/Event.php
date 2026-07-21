<?php

namespace Voxel\IntegrationCenter\Core;

use Voxel\IntegrationCenter\Contracts\EventInterface;
use Ramsey\Uuid\Uuid;

/**
 * Classe base para eventos do Integration Center
 * 
 * Implementa a interface EventInterface e fornece funcionalidades
 * comuns para todos os eventos.
 */
abstract class Event implements EventInterface
{
    protected string $eventId;
    protected string $eventType;
    protected string $aggregateId;
    protected string $aggregateType;
    protected array $payload;
    protected \DateTime $timestamp;
    protected $tenantId;
    protected $userId;
    protected int $version = 1;

    /**
     * Construtor
     * 
     * @param string $aggregateId ID do agregado
     * @param string $aggregateType Tipo do agregado
     * @param array $payload Dados do evento
     * @param $tenantId ID do tenant
     * @param $userId ID do usuário (opcional)
     */
    public function __construct(
        string $aggregateId,
        string $aggregateType,
        array $payload,
        $tenantId,
        $userId = null
    ) {
        $this->eventId = Uuid::uuid4()->toString();
        $this->aggregateId = $aggregateId;
        $this->aggregateType = $aggregateType;
        $this->payload = $payload;
        $this->tenantId = $tenantId;
        $this->userId = $userId;
        $this->timestamp = new \DateTime('now', new \DateTimeZone('UTC'));
    }

    /**
     * {@inheritDoc}
     */
    public function getEventType(): string
    {
        return $this->eventType;
    }

    /**
     * {@inheritDoc}
     */
    public function getAggregateId(): string
    {
        return $this->aggregateId;
    }

    /**
     * {@inheritDoc}
     */
    public function getAggregateType(): string
    {
        return $this->aggregateType;
    }

    /**
     * {@inheritDoc}
     */
    public function getPayload(): array
    {
        return $this->payload;
    }

    /**
     * {@inheritDoc}
     */
    public function getTimestamp(): \DateTime
    {
        return $this->timestamp;
    }

    /**
     * {@inheritDoc}
     */
    public function getTenantId()
    {
        return $this->tenantId;
    }

    /**
     * {@inheritDoc}
     */
    public function getUserId()
    {
        return $this->userId;
    }

    /**
     * {@inheritDoc}
     */
    public function getEventId(): string
    {
        return $this->eventId;
    }

    /**
     * {@inheritDoc}
     */
    public function getVersion(): int
    {
        return $this->version;
    }

    /**
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return [
            'event_id' => $this->eventId,
            'event_type' => $this->eventType,
            'aggregate_id' => $this->aggregateId,
            'aggregate_type' => $this->aggregateType,
            'payload' => $this->payload,
            'timestamp' => $this->timestamp->format('Y-m-d H:i:s'),
            'tenant_id' => $this->tenantId,
            'user_id' => $this->userId,
            'version' => $this->version,
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Criar evento a partir de array
     * 
     * @param array $data Dados do evento
     * @return static
     */
    public static function fromArray(array $data): static
    {
        $event = new static(
            $data['aggregate_id'],
            $data['aggregate_type'],
            $data['payload'],
            $data['tenant_id'],
            $data['user_id'] ?? null
        );

        if (isset($data['event_id'])) {
            $event->eventId = $data['event_id'];
        }

        if (isset($data['timestamp'])) {
            $event->timestamp = new \DateTime($data['timestamp'], new \DateTimeZone('UTC'));
        }

        if (isset($data['version'])) {
            $event->version = $data['version'];
        }

        return $event;
    }
}
