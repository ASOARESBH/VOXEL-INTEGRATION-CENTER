<?php

namespace Voxel\IntegrationCenter\Controllers;

use Voxel\IntegrationCenter\Auth\AuthorizationService;
use Voxel\IntegrationCenter\Middleware\AuthorizationMiddleware;
use Voxel\IntegrationCenter\Core\Logger;

/**
 * RoleManagementController — Controlador administrativo de roles
 * 
 * Gerencia criação, edição e deleção de roles e permissões
 * com endpoints protegidos por RBAC.
 */
class RoleManagementController
{
    private AuthorizationService $authzService;
    private AuthorizationMiddleware $middleware;
    private Logger $logger;

    /**
     * Construtor
     */
    public function __construct()
    {
        $this->authzService = new AuthorizationService();
        $this->middleware = new AuthorizationMiddleware();
        $this->logger = new Logger();
    }

    /**
     * GET /api/v1/admin/roles
     * 
     * Listar todos os roles do tenant
     * 
     * @return void
     */
    public function listRoles(): void
    {
        if (!$this->middleware->authenticate()) {
            return;
        }

        if (!$this->middleware->authorize('roles', 'read')) {
            return;
        }

        try {
            $tenantId = $_SERVER['AUTH_TENANT_ID'];

            $roles = \DB::select(
                'SELECT id, name, description, is_system, created_at FROM auth_roles 
                 WHERE tenant_id = ? ORDER BY name',
                [$tenantId]
            );

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'roles' => $roles,
            ]);
        } catch (\Exception $e) {
            $this->logger->error('List roles error', ['error' => $e->getMessage()]);

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to list roles',
            ]);
        }
    }

    /**
     * POST /api/v1/admin/roles
     * 
     * Criar novo role
     * 
     * @return void
     */
    public function createRole(): void
    {
        if (!$this->middleware->authenticate()) {
            return;
        }

        if (!$this->middleware->authorize('roles', 'write')) {
            return;
        }

        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!isset($input['name'])) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Role name is required',
                ]);
                return;
            }

            $tenantId = $_SERVER['AUTH_TENANT_ID'];
            $success = $this->authzService->createRole(
                $tenantId,
                $input['name'],
                $input['description'] ?? ''
            );

            if (!$success) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Failed to create role',
                ]);
                return;
            }

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Role created successfully',
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Create role error', ['error' => $e->getMessage()]);

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to create role',
            ]);
        }
    }

    /**
     * DELETE /api/v1/admin/roles/{roleName}
     * 
     * Deletar role
     * 
     * @return void
     */
    public function deleteRole(): void
    {
        if (!$this->middleware->authenticate()) {
            return;
        }

        if (!$this->middleware->authorize('roles', 'delete')) {
            return;
        }

        try {
            $roleName = $_GET['role'] ?? null;

            if (!$roleName) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Role name is required',
                ]);
                return;
            }

            $tenantId = $_SERVER['AUTH_TENANT_ID'];
            $success = $this->authzService->deleteRole($tenantId, $roleName);

            if (!$success) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Failed to delete role',
                ]);
                return;
            }

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Role deleted successfully',
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Delete role error', ['error' => $e->getMessage()]);

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to delete role',
            ]);
        }
    }

    /**
     * GET /api/v1/admin/roles/{roleName}/permissions
     * 
     * Obter permissões de um role
     * 
     * @return void
     */
    public function getRolePermissions(): void
    {
        if (!$this->middleware->authenticate()) {
            return;
        }

        if (!$this->middleware->authorize('roles', 'read')) {
            return;
        }

        try {
            $roleName = $_GET['role'] ?? null;

            if (!$roleName) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Role name is required',
                ]);
                return;
            }

            $tenantId = $_SERVER['AUTH_TENANT_ID'];
            $permissions = $this->authzService->getRolePermissions($roleName, $tenantId);

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'role' => $roleName,
                'permissions' => $permissions,
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Get role permissions error', ['error' => $e->getMessage()]);

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to get role permissions',
            ]);
        }
    }

    /**
     * POST /api/v1/admin/roles/{roleName}/permissions
     * 
     * Atribuir permissão a role
     * 
     * @return void
     */
    public function grantPermission(): void
    {
        if (!$this->middleware->authenticate()) {
            return;
        }

        if (!$this->middleware->authorize('roles', 'write')) {
            return;
        }

        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $roleName = $_GET['role'] ?? null;

            if (!$roleName || !isset($input['resource']) || !isset($input['action'])) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Role name, resource and action are required',
                ]);
                return;
            }

            $tenantId = $_SERVER['AUTH_TENANT_ID'];
            $success = $this->authzService->grantPermission(
                $tenantId,
                $roleName,
                $input['resource'],
                $input['action']
            );

            if (!$success) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Failed to grant permission',
                ]);
                return;
            }

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Permission granted successfully',
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Grant permission error', ['error' => $e->getMessage()]);

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to grant permission',
            ]);
        }
    }

    /**
     * DELETE /api/v1/admin/roles/{roleName}/permissions
     * 
     * Remover permissão de role
     * 
     * @return void
     */
    public function revokePermission(): void
    {
        if (!$this->middleware->authenticate()) {
            return;
        }

        if (!$this->middleware->authorize('roles', 'write')) {
            return;
        }

        try {
            $roleName = $_GET['role'] ?? null;
            $resource = $_GET['resource'] ?? null;
            $action = $_GET['action'] ?? null;

            if (!$roleName || !$resource || !$action) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Role name, resource and action are required',
                ]);
                return;
            }

            $tenantId = $_SERVER['AUTH_TENANT_ID'];
            $success = $this->authzService->revokePermission(
                $tenantId,
                $roleName,
                $resource,
                $action
            );

            if (!$success) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Failed to revoke permission',
                ]);
                return;
            }

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Permission revoked successfully',
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Revoke permission error', ['error' => $e->getMessage()]);

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to revoke permission',
            ]);
        }
    }

    /**
     * GET /api/v1/admin/audit/authorization
     * 
     * Obter histórico de autorização
     * 
     * @return void
     */
    public function getAuthorizationHistory(): void
    {
        if (!$this->middleware->authenticate()) {
            return;
        }

        if (!$this->middleware->authorize('audit', 'read')) {
            return;
        }

        try {
            $userId = $_GET['user_id'] ?? $_SERVER['AUTH_USER_ID'];
            $limit = (int) ($_GET['limit'] ?? 100);
            $tenantId = $_SERVER['AUTH_TENANT_ID'];

            $history = \DB::select(
                'SELECT * FROM auth_authorization_log
                 WHERE user_id = ? AND tenant_id = ?
                 ORDER BY created_at DESC
                 LIMIT ?',
                [$userId, $tenantId, $limit]
            );

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'user_id' => $userId,
                'history' => $history,
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Get authorization history error', ['error' => $e->getMessage()]);

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to get authorization history',
            ]);
        }
    }
}
