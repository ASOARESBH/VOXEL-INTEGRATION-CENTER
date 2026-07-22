<?php

namespace Voxel\IntegrationCenter\Models;

use Voxel\IntegrationCenter\Core\Model;

/**
 * Modelo Permission — Permissões do sistema
 * 
 * Representa uma permissão (recurso + ação) que pode ser
 * atribuída a roles para controle de acesso.
 */
class Permission extends Model
{
    protected string $table = 'auth_permissions';
    protected array $fillable = [
        'resource',
        'action',
        'description',
    ];
    protected array $casts = [
        'id' => 'int',
        'created_at' => 'datetime',
    ];

    /**
     * Obter identificador único da permissão
     * 
     * @return string Formato: resource:action
     */
    public function getKey(): string
    {
        return "{$this->resource}:{$this->action}";
    }

    /**
     * Encontrar permissão por recurso e ação
     * 
     * @param string $resource Recurso
     * @param string $action Ação
     * @return Permission|null
     */
    public static function findByResourceAction(string $resource, string $action): ?Permission
    {
        return static::query()
            ->where('resource', $resource)
            ->where('action', $action)
            ->first();
    }

    /**
     * Obter todas as permissões de um recurso
     * 
     * @param string $resource Recurso
     * @return array
     */
    public static function findByResource(string $resource): array
    {
        return static::query()
            ->where('resource', $resource)
            ->get()
            ->toArray();
    }

    /**
     * Obter todas as permissões de uma ação
     * 
     * @param string $action Ação
     * @return array
     */
    public static function findByAction(string $action): array
    {
        return static::query()
            ->where('action', $action)
            ->get()
            ->toArray();
    }

    /**
     * Obter todos os recursos únicos
     * 
     * @return array
     */
    public static function getResources(): array
    {
        $results = \DB::select(
            'SELECT DISTINCT resource FROM auth_permissions ORDER BY resource'
        );

        return array_map(fn($r) => $r->resource, $results);
    }

    /**
     * Obter todas as ações únicas
     * 
     * @return array
     */
    public static function getActions(): array
    {
        $results = \DB::select(
            'SELECT DISTINCT action FROM auth_permissions ORDER BY action'
        );

        return array_map(fn($a) => $a->action, $results);
    }
}
