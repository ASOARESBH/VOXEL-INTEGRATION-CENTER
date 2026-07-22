<?php

namespace Voxel\IntegrationCenter\Middleware;

use Voxel\IntegrationCenter\Auth\AuthenticationService;
use Voxel\IntegrationCenter\Auth\AuthorizationService;
use Voxel\IntegrationCenter\Auth\JWTManager;
use Voxel\IntegrationCenter\Core\Logger;

/**
 * Authorization Middleware — Middleware de proteção de rotas
 * 
 * Valida autenticação e autorização antes de permitir acesso
 * a endpoints protegidos, com suporte a RBAC granular.
 */
class AuthorizationMiddleware
{
    private AuthenticationService $authService;
    private AuthorizationService $authzService;
    private Logger $logger;

    /**
     * Construtor
     */
    public function __construct()
    {
        $jwtManager = new JWTManager(
            $_ENV['JWT_SECRET'] ?? 'your-secret-key-change-in-production'
        );

        $this->authService = new AuthenticationService($jwtManager);
        $this->authzService = new AuthorizationService();
        $this->logger = new Logger();
    }

    /**
     * Verificar autenticação (middleware básico)
     * 
     * @return bool
     */
    public function authenticate(): bool
    {
        $token = $this->extractToken();

        if (!$token) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'Token not provided',
            ]);
            return false;
        }

        $validation = $this->authService->validate($token);

        if (!$validation['valid']) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'Invalid or expired token',
            ]);
            return false;
        }

        // Armazenar dados do usuário no contexto global
        $_SERVER['AUTH_USER_ID'] = $validation['user']['id'];
        $_SERVER['AUTH_TENANT_ID'] = $validation['user']['tenant_id'];
        $_SERVER['AUTH_ROLES'] = $validation['user']['roles'] ?? [];

        return true;
    }

    /**
     * Verificar autorização (middleware de RBAC)
     * 
     * @param string $resource Recurso
     * @param string $action Ação
     * @return bool
     */
    public function authorize(string $resource, string $action): bool
    {
        if (!isset($_SERVER['AUTH_USER_ID']) || !isset($_SERVER['AUTH_TENANT_ID'])) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'User not authenticated',
            ]);
            return false;
        }

        $userId = $_SERVER['AUTH_USER_ID'];
        $tenantId = $_SERVER['AUTH_TENANT_ID'];

        $allowed = $this->authzService->authorize(
            $userId,
            $tenantId,
            $resource,
            $action,
            $_SERVER['REQUEST_URI'] ?? ''
        );

        if (!$allowed) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Insufficient permissions',
                'resource' => $resource,
                'action' => $action,
            ]);

            $this->logger->warning('Authorization denied', [
                'user_id' => $userId,
                'resource' => $resource,
                'action' => $action,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Verificar se usuário tem role específico
     * 
     * @param string $roleName Nome do role
     * @return bool
     */
    public function requireRole(string $roleName): bool
    {
        if (!isset($_SERVER['AUTH_USER_ID']) || !isset($_SERVER['AUTH_TENANT_ID'])) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'User not authenticated',
            ]);
            return false;
        }

        $userId = $_SERVER['AUTH_USER_ID'];
        $tenantId = $_SERVER['AUTH_TENANT_ID'];

        $hasRole = $this->authzService->hasRole($userId, $tenantId, $roleName);

        if (!$hasRole) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Insufficient role',
                'required_role' => $roleName,
            ]);

            $this->logger->warning('Role check failed', [
                'user_id' => $userId,
                'required_role' => $roleName,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Verificar se usuário tem qualquer um dos roles
     * 
     * @param array $roleNames Nomes dos roles
     * @return bool
     */
    public function requireAnyRole(array $roleNames): bool
    {
        if (!isset($_SERVER['AUTH_USER_ID']) || !isset($_SERVER['AUTH_TENANT_ID'])) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'User not authenticated',
            ]);
            return false;
        }

        $userId = $_SERVER['AUTH_USER_ID'];
        $tenantId = $_SERVER['AUTH_TENANT_ID'];
        $userRoles = $_SERVER['AUTH_ROLES'] ?? [];

        $hasRole = false;
        foreach ($roleNames as $roleName) {
            if (in_array($roleName, $userRoles)) {
                $hasRole = true;
                break;
            }
        }

        if (!$hasRole) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Insufficient role',
                'required_roles' => $roleNames,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Obter dados do usuário autenticado
     * 
     * @return array|null
     */
    public function getAuthenticatedUser(): ?array
    {
        if (!isset($_SERVER['AUTH_USER_ID'])) {
            return null;
        }

        return [
            'id' => $_SERVER['AUTH_USER_ID'],
            'tenant_id' => $_SERVER['AUTH_TENANT_ID'] ?? null,
            'roles' => $_SERVER['AUTH_ROLES'] ?? [],
        ];
    }

    /**
     * Extrair token do header Authorization
     * 
     * @return string|null
     */
    private function extractToken(): ?string
    {
        $headers = getallheaders();

        if (!isset($headers['Authorization'])) {
            return null;
        }

        $authHeader = $headers['Authorization'];

        if (!preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
            return null;
        }

        return $matches[1];
    }
}
