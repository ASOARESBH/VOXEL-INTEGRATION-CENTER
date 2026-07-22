<?php

namespace Voxel\IntegrationCenter\Auth;

use Voxel\IntegrationCenter\Contracts\AuthorizationServiceInterface;
use Voxel\IntegrationCenter\Models\User;
use Voxel\IntegrationCenter\Models\Permission;
use Voxel\IntegrationCenter\Models\RolePermission;
use Voxel\IntegrationCenter\Models\AuthorizationLog;
use Voxel\IntegrationCenter\Core\Logger;

/**
 * Authorization Service — Serviço centralizado de autorização (RBAC)
 * 
 * Implementa controle de acesso baseado em papéis com suporte a
 * permissões granulares, herança de roles e auditoria completa.
 */
class AuthorizationService implements AuthorizationServiceInterface
{
    private Logger $logger;

    /**
     * Construtor
     * 
     * @param Logger $logger Logger para auditoria
     */
    public function __construct(Logger $logger = null)
    {
        $this->logger = $logger ?? new Logger();
    }

    /**
     * {@inheritDoc}
     */
    public function hasPermission(int $userId, int $tenantId, string $resource, string $action): bool
    {
        try {
            $user = User::find($userId);

            if (!$user || $user->tenant_id !== $tenantId) {
                return false;
            }

            // Obter roles do usuário
            $roles = $this->getRoles($userId, $tenantId);

            if (empty($roles)) {
                return false;
            }

            // Verificar se algum role tem a permissão
            foreach ($roles as $role) {
                if ($this->roleHasPermission($role, $resource, $action, $tenantId)) {
                    return true;
                }
            }

            return false;
        } catch (\Exception $e) {
            $this->logger->error('Permission check error', [
                'user_id' => $userId,
                'resource' => $resource,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function hasRole(int $userId, int $tenantId, string $roleName): bool
    {
        $roles = $this->getRoles($userId, $tenantId);

        return in_array($roleName, $roles);
    }

    /**
     * {@inheritDoc}
     */
    public function getPermissions(int $userId, int $tenantId): array
    {
        try {
            $user = User::find($userId);

            if (!$user || $user->tenant_id !== $tenantId) {
                return [];
            }

            $roles = $this->getRoles($userId, $tenantId);
            $permissions = [];

            foreach ($roles as $role) {
                $rolePermissions = $this->getRolePermissions($role, $tenantId);
                $permissions = array_merge($permissions, $rolePermissions);
            }

            return array_unique($permissions);
        } catch (\Exception $e) {
            $this->logger->error('Get permissions error', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * {@inheritDoc}
     */
    public function getRoles(int $userId, int $tenantId): array
    {
        try {
            $results = \DB::select(
                'SELECT r.name FROM auth_roles r
                 JOIN auth_user_roles ur ON r.id = ur.role_id
                 WHERE ur.user_id = ? AND ur.tenant_id = ?',
                [$userId, $tenantId]
            );

            return array_map(fn($r) => $r->name, $results);
        } catch (\Exception $e) {
            $this->logger->error('Get roles error', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * {@inheritDoc}
     */
    public function assignRole(int $userId, int $tenantId, string $roleName): bool
    {
        try {
            $user = User::find($userId);

            if (!$user || $user->tenant_id !== $tenantId) {
                return false;
            }

            // Verificar se role existe
            $role = \DB::selectOne(
                'SELECT id FROM auth_roles WHERE name = ? AND tenant_id = ?',
                [$roleName, $tenantId]
            );

            if (!$role) {
                return false;
            }

            // Verificar se já tem o role
            $existing = \DB::selectOne(
                'SELECT id FROM auth_user_roles WHERE user_id = ? AND role_id = ? AND tenant_id = ?',
                [$userId, $role->id, $tenantId]
            );

            if ($existing) {
                return true;
            }

            // Atribuir role
            \DB::insert(
                'INSERT INTO auth_user_roles (user_id, role_id, tenant_id) VALUES (?, ?, ?)',
                [$userId, $role->id, $tenantId]
            );

            $this->logger->info('Role assigned', [
                'user_id' => $userId,
                'role' => $roleName,
                'tenant_id' => $tenantId,
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Assign role error', [
                'user_id' => $userId,
                'role' => $roleName,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function removeRole(int $userId, int $tenantId, string $roleName): bool
    {
        try {
            $user = User::find($userId);

            if (!$user || $user->tenant_id !== $tenantId) {
                return false;
            }

            // Encontrar role
            $role = \DB::selectOne(
                'SELECT id FROM auth_roles WHERE name = ? AND tenant_id = ?',
                [$roleName, $tenantId]
            );

            if (!$role) {
                return false;
            }

            // Remover role
            \DB::delete(
                'DELETE FROM auth_user_roles WHERE user_id = ? AND role_id = ? AND tenant_id = ?',
                [$userId, $role->id, $tenantId]
            );

            $this->logger->info('Role removed', [
                'user_id' => $userId,
                'role' => $roleName,
                'tenant_id' => $tenantId,
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Remove role error', [
                'user_id' => $userId,
                'role' => $roleName,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function createRole(int $tenantId, string $roleName, string $description = ''): bool
    {
        try {
            // Verificar se role já existe
            $existing = \DB::selectOne(
                'SELECT id FROM auth_roles WHERE name = ? AND tenant_id = ?',
                [$roleName, $tenantId]
            );

            if ($existing) {
                return false;
            }

            \DB::insert(
                'INSERT INTO auth_roles (tenant_id, name, description) VALUES (?, ?, ?)',
                [$tenantId, $roleName, $description]
            );

            $this->logger->info('Role created', [
                'role' => $roleName,
                'tenant_id' => $tenantId,
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Create role error', [
                'role' => $roleName,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function deleteRole(int $tenantId, string $roleName): bool
    {
        try {
            $role = \DB::selectOne(
                'SELECT id FROM auth_roles WHERE name = ? AND tenant_id = ?',
                [$roleName, $tenantId]
            );

            if (!$role) {
                return false;
            }

            // Não permitir deletar roles do sistema
            $isSystem = \DB::selectOne(
                'SELECT is_system FROM auth_roles WHERE id = ?',
                [$role->id]
            );

            if ($isSystem && $isSystem->is_system) {
                return false;
            }

            // Remover associações
            \DB::delete('DELETE FROM auth_user_roles WHERE role_id = ?', [$role->id]);
            \DB::delete('DELETE FROM auth_role_permissions WHERE role_id = ?', [$role->id]);

            // Deletar role
            \DB::delete('DELETE FROM auth_roles WHERE id = ?', [$role->id]);

            $this->logger->info('Role deleted', [
                'role' => $roleName,
                'tenant_id' => $tenantId,
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Delete role error', [
                'role' => $roleName,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function grantPermission(int $tenantId, string $roleName, string $resource, string $action): bool
    {
        try {
            // Encontrar role
            $role = \DB::selectOne(
                'SELECT id FROM auth_roles WHERE name = ? AND tenant_id = ?',
                [$roleName, $tenantId]
            );

            if (!$role) {
                return false;
            }

            // Encontrar permissão
            $permission = Permission::findByResourceAction($resource, $action);

            if (!$permission) {
                return false;
            }

            // Atribuir permissão
            return RolePermission::grant($role->id, $permission->id, $tenantId);
        } catch (\Exception $e) {
            $this->logger->error('Grant permission error', [
                'role' => $roleName,
                'resource' => $resource,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function revokePermission(int $tenantId, string $roleName, string $resource, string $action): bool
    {
        try {
            // Encontrar role
            $role = \DB::selectOne(
                'SELECT id FROM auth_roles WHERE name = ? AND tenant_id = ?',
                [$roleName, $tenantId]
            );

            if (!$role) {
                return false;
            }

            // Encontrar permissão
            $permission = Permission::findByResourceAction($resource, $action);

            if (!$permission) {
                return false;
            }

            // Remover permissão
            return RolePermission::revoke($role->id, $permission->id, $tenantId);
        } catch (\Exception $e) {
            $this->logger->error('Revoke permission error', [
                'role' => $roleName,
                'resource' => $resource,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function getRolePermissions(string $roleName, int $tenantId): array
    {
        try {
            $role = \DB::selectOne(
                'SELECT id FROM auth_roles WHERE name = ? AND tenant_id = ?',
                [$roleName, $tenantId]
            );

            if (!$role) {
                return [];
            }

            return RolePermission::getPermissionKeys($role->id, $tenantId);
        } catch (\Exception $e) {
            $this->logger->error('Get role permissions error', [
                'role' => $roleName,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * {@inheritDoc}
     */
    public function authorize(int $userId, int $tenantId, string $resource, string $action, string $context = ''): bool
    {
        $allowed = $this->hasPermission($userId, $tenantId, $resource, $action);

        if ($allowed) {
            AuthorizationLog::logAllowed($userId, $tenantId, $resource, $action, $context);
        } else {
            AuthorizationLog::logDenied($userId, $tenantId, $resource, $action, 'Permission denied', $context);
        }

        return $allowed;
    }

    /**
     * {@inheritDoc}
     */
    public function getAuthorizationHistory(int $userId, int $tenantId, int $limit = 100): array
    {
        return AuthorizationLog::getHistory($userId, $tenantId, $limit);
    }

    /**
     * Verificar se role tem permissão (método privado)
     */
    private function roleHasPermission(string $roleName, string $resource, string $action, int $tenantId): bool
    {
        $permissions = $this->getRolePermissions($roleName, $tenantId);
        $permissionKey = "{$resource}:{$action}";

        return in_array($permissionKey, $permissions);
    }
}
