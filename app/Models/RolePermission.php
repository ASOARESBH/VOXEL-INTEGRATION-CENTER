<?php

namespace Voxel\IntegrationCenter\Models;

use Voxel\IntegrationCenter\Core\Model;

/**
 * Modelo RolePermission — Associação entre roles e permissões
 * 
 * Mapeia quais permissões estão atribuídas a cada role,
 * com isolamento por tenant.
 */
class RolePermission extends Model
{
    protected string $table = 'auth_role_permissions';
    protected array $fillable = [
        'role_id',
        'permission_id',
        'tenant_id',
    ];
    protected array $casts = [
        'id' => 'int',
        'role_id' => 'int',
        'permission_id' => 'int',
        'tenant_id' => 'int',
        'granted_at' => 'datetime',
    ];

    /**
     * Obter permissões de um role
     * 
     * @param int $roleId ID do role
     * @param int $tenantId ID do tenant
     * @return array
     */
    public static function findByRole(int $roleId, int $tenantId): array
    {
        $results = \DB::select(
            'SELECT p.* FROM auth_permissions p
             JOIN auth_role_permissions rp ON p.id = rp.permission_id
             WHERE rp.role_id = ? AND rp.tenant_id = ?',
            [$roleId, $tenantId]
        );

        return $results;
    }

    /**
     * Obter roles de uma permissão
     * 
     * @param int $permissionId ID da permissão
     * @param int $tenantId ID do tenant
     * @return array
     */
    public static function findByPermission(int $permissionId, int $tenantId): array
    {
        $results = \DB::select(
            'SELECT r.* FROM auth_roles r
             JOIN auth_role_permissions rp ON r.id = rp.role_id
             WHERE rp.permission_id = ? AND rp.tenant_id = ?',
            [$permissionId, $tenantId]
        );

        return $results;
    }

    /**
     * Verificar se role tem permissão
     * 
     * @param int $roleId ID do role
     * @param int $permissionId ID da permissão
     * @param int $tenantId ID do tenant
     * @return bool
     */
    public static function hasPermission(int $roleId, int $permissionId, int $tenantId): bool
    {
        $result = \DB::selectOne(
            'SELECT COUNT(*) as count FROM auth_role_permissions
             WHERE role_id = ? AND permission_id = ? AND tenant_id = ?',
            [$roleId, $permissionId, $tenantId]
        );

        return $result->count > 0;
    }

    /**
     * Atribuir permissão a role
     * 
     * @param int $roleId ID do role
     * @param int $permissionId ID da permissão
     * @param int $tenantId ID do tenant
     * @return bool
     */
    public static function grant(int $roleId, int $permissionId, int $tenantId): bool
    {
        // Verificar se já existe
        if (static::hasPermission($roleId, $permissionId, $tenantId)) {
            return true;
        }

        try {
            \DB::insert(
                'INSERT INTO auth_role_permissions (role_id, permission_id, tenant_id) VALUES (?, ?, ?)',
                [$roleId, $permissionId, $tenantId]
            );
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Remover permissão de role
     * 
     * @param int $roleId ID do role
     * @param int $permissionId ID da permissão
     * @param int $tenantId ID do tenant
     * @return bool
     */
    public static function revoke(int $roleId, int $permissionId, int $tenantId): bool
    {
        \DB::delete(
            'DELETE FROM auth_role_permissions
             WHERE role_id = ? AND permission_id = ? AND tenant_id = ?',
            [$roleId, $permissionId, $tenantId]
        );

        return true;
    }

    /**
     * Obter permissões em formato key (resource:action)
     * 
     * @param int $roleId ID do role
     * @param int $tenantId ID do tenant
     * @return array
     */
    public static function getPermissionKeys(int $roleId, int $tenantId): array
    {
        $permissions = static::findByRole($roleId, $tenantId);

        return array_map(
            fn($p) => "{$p->resource}:{$p->action}",
            $permissions
        );
    }
}
