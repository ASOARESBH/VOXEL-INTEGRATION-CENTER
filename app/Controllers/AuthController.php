<?php

namespace Voxel\IntegrationCenter\Controllers;

use Voxel\IntegrationCenter\Auth\AuthenticationService;
use Voxel\IntegrationCenter\Auth\JWTManager;
use Voxel\IntegrationCenter\Core\Logger;

/**
 * AuthController — Controlador de autenticação
 * 
 * Gerencia endpoints de login, logout, refresh de tokens
 * e validação centralizada.
 */
class AuthController
{
    private AuthenticationService $authService;
    private Logger $logger;

    /**
     * Construtor
     */
    public function __construct()
    {
        $jwtManager = new JWTManager(
            $_ENV['JWT_SECRET'] ?? 'your-secret-key-change-in-production',
            (int) ($_ENV['JWT_EXPIRATION'] ?? 3600),
            (int) ($_ENV['JWT_REFRESH_EXPIRATION'] ?? 2592000)
        );

        $this->authService = new AuthenticationService($jwtManager);
        $this->logger = new Logger();
    }

    /**
     * POST /api/v1/auth/login
     * 
     * Autenticar usuário e retornar tokens
     * 
     * @return void
     */
    public function login(): void
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!isset($input['email']) || !isset($input['password'])) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Email and password are required',
                ]);
                return;
            }

            $result = $this->authService->login($input['email'], $input['password']);

            if (!$result['success']) {
                http_response_code(401);
                echo json_encode($result);
                return;
            }

            http_response_code(200);
            echo json_encode($result);
        } catch (\Exception $e) {
            $this->logger->error('Login error', [
                'error' => $e->getMessage(),
            ]);

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Authentication failed',
            ]);
        }
    }

    /**
     * POST /api/v1/auth/logout
     * 
     * Fazer logout do usuário
     * 
     * @return void
     */
    public function logout(): void
    {
        try {
            $token = $this->extractToken();

            if (!$token) {
                http_response_code(401);
                echo json_encode([
                    'success' => false,
                    'error' => 'Token not provided',
                ]);
                return;
            }

            $result = $this->authService->logout($token);

            if (!$result) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Logout failed',
                ]);
                return;
            }

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Logged out successfully',
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Logout error', [
                'error' => $e->getMessage(),
            ]);

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Logout failed',
            ]);
        }
    }

    /**
     * POST /api/v1/auth/refresh
     * 
     * Renovar access token usando refresh token
     * 
     * @return void
     */
    public function refresh(): void
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!isset($input['refresh_token'])) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Refresh token is required',
                ]);
                return;
            }

            $result = $this->authService->refresh($input['refresh_token']);

            if (!$result['success']) {
                http_response_code(401);
                echo json_encode($result);
                return;
            }

            http_response_code(200);
            echo json_encode($result);
        } catch (\Exception $e) {
            $this->logger->error('Token refresh error', [
                'error' => $e->getMessage(),
            ]);

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Token refresh failed',
            ]);
        }
    }

    /**
     * GET /api/v1/auth/validate
     * 
     * Validar token JWT
     * 
     * @return void
     */
    public function validate(): void
    {
        try {
            $token = $this->extractToken();

            if (!$token) {
                http_response_code(401);
                echo json_encode([
                    'valid' => false,
                    'error' => 'Token not provided',
                ]);
                return;
            }

            $result = $this->authService->validate($token);

            http_response_code($result['valid'] ? 200 : 401);
            echo json_encode($result);
        } catch (\Exception $e) {
            $this->logger->error('Token validation error', [
                'error' => $e->getMessage(),
            ]);

            http_response_code(500);
            echo json_encode([
                'valid' => false,
                'error' => 'Validation failed',
            ]);
        }
    }

    /**
     * GET /api/v1/auth/me
     * 
     * Obter dados do usuário atual
     * 
     * @return void
     */
    public function me(): void
    {
        try {
            $token = $this->extractToken();

            if (!$token) {
                http_response_code(401);
                echo json_encode([
                    'success' => false,
                    'error' => 'Token not provided',
                ]);
                return;
            }

            $user = $this->authService->getCurrentUser($token);

            if (!$user) {
                http_response_code(401);
                echo json_encode([
                    'success' => false,
                    'error' => 'User not found',
                ]);
                return;
            }

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'user' => $user,
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Get current user error', [
                'error' => $e->getMessage(),
            ]);

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to get user',
            ]);
        }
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
