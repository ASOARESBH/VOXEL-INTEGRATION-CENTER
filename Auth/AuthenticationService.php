<?php

namespace Voxel\IntegrationCenter\Auth;

use Voxel\IntegrationCenter\Contracts\AuthServiceInterface;
use Voxel\IntegrationCenter\Models\User;
use Voxel\IntegrationCenter\Models\AuthToken;
use Voxel\IntegrationCenter\Core\Logger;
use Ramsey\Uuid\Uuid;

/**
 * Authentication Service — Serviço centralizado de autenticação
 * 
 * Implementa login, logout, refresh de tokens, validação e revogação
 * com suporte a isolamento por tenant e auditoria.
 */
class AuthenticationService implements AuthServiceInterface
{
    private JWTManager $jwtManager;
    private Logger $logger;

    /**
     * Construtor
     * 
     * @param JWTManager $jwtManager Gerenciador de JWT
     * @param Logger $logger Logger para auditoria
     */
    public function __construct(JWTManager $jwtManager, Logger $logger = null)
    {
        $this->jwtManager = $jwtManager;
        $this->logger = $logger ?? new Logger();
    }

    /**
     * {@inheritDoc}
     */
    public function login(string $email, string $password): array
    {
        try {
            // Extrair tenant_id do email (formato: email@tenant.local)
            // Alternativa: obter do header ou contexto
            $tenantId = $this->extractTenantId($email);

            if (!$tenantId) {
                $this->logAuthEvent('login', null, 'failure', 'Invalid email format');
                return [
                    'success' => false,
                    'error' => 'Invalid credentials',
                ];
            }

            // Validar credenciais
            $user = User::validateCredentials($email, $password, $tenantId);

            if (!$user) {
                $this->logAuthEvent('login', null, 'failure', 'Invalid credentials', $tenantId);
                return [
                    'success' => false,
                    'error' => 'Invalid credentials',
                ];
            }

            // Verificar se usuário está ativo
            if (!$user->isActive()) {
                $this->logAuthEvent('login', $user->id, 'failure', 'User inactive', $tenantId);
                return [
                    'success' => false,
                    'error' => 'User account is inactive',
                ];
            }

            // Gerar tokens
            $tokenFamily = Uuid::uuid4()->toString();
            $accessToken = $this->jwtManager->generateAccessToken(
                $user->id,
                $tenantId,
                $user->getRoles(),
                $tokenFamily
            );
            $refreshToken = $this->jwtManager->generateRefreshToken(
                $user->id,
                $tenantId,
                $tokenFamily
            );

            // Persistir tokens no banco
            $this->storeTokens($user->id, $tenantId, $accessToken, $refreshToken, $tokenFamily);

            // Registrar login
            $user->recordLogin($_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '');

            // Criar sessão
            $sessionId = $this->createSession($user->id, $tenantId, $accessToken, $refreshToken);

            $this->logAuthEvent('login', $user->id, 'success', null, $tenantId);

            return [
                'success' => true,
                'token' => $accessToken,
                'refresh_token' => $refreshToken,
                'session_id' => $sessionId,
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'name' => $user->getFullName(),
                    'roles' => $user->getRoles(),
                ],
                'expires_in' => $this->jwtManager->getAccessTokenExpiration(),
            ];
        } catch (\Exception $e) {
            $this->logger->error('Login error', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => 'Authentication failed',
            ];
        }
    }

    /**
     * {@inheritDoc}
     */
    public function logout(string $token): bool
    {
        try {
            $claims = $this->jwtManager->extractClaims($token);

            if (!$claims) {
                return false;
            }

            $userId = $claims['sub'] ?? null;
            $tenantId = $claims['tenant_id'] ?? null;
            $jti = $claims['jti'] ?? null;

            if (!$userId || !$tenantId) {
                return false;
            }

            // Revogar token
            $tokenHash = hash('sha256', $token);
            $authToken = AuthToken::findByHash($tokenHash);

            if ($authToken) {
                $authToken->revoke('User logout');
            }

            // Revogar sessão
            \DB::update(
                'UPDATE auth_sessions SET status = ? WHERE user_id = ? AND tenant_id = ?',
                ['revoked', $userId, $tenantId]
            );

            $this->logAuthEvent('logout', $userId, 'success', null, $tenantId);

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Logout error', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function refresh(string $refreshToken): array
    {
        try {
            $claims = $this->jwtManager->validateToken($refreshToken);

            if (!$claims || $claims['type'] !== 'refresh') {
                $this->logAuthEvent('token_refresh', null, 'failure', 'Invalid refresh token');
                return [
                    'success' => false,
                    'error' => 'Invalid refresh token',
                ];
            }

            $userId = $claims['sub'];
            $tenantId = $claims['tenant_id'];
            $tokenFamily = $claims['family'];

            // Detectar token reuse (segurança)
            if (AuthToken::detectTokenReuse($tokenFamily, $userId)) {
                // Revogar todos os tokens da família
                AuthToken::revokeAllUserTokens($userId, $tenantId, 'Token reuse detected');
                $this->logAuthEvent('token_refresh', $userId, 'failure', 'Token reuse detected', $tenantId);

                return [
                    'success' => false,
                    'error' => 'Token reuse detected. All sessions revoked.',
                ];
            }

            // Obter usuário
            $user = User::find($userId);

            if (!$user || !$user->isActive()) {
                $this->logAuthEvent('token_refresh', $userId, 'failure', 'User inactive', $tenantId);
                return [
                    'success' => false,
                    'error' => 'User account is inactive',
                ];
            }

            // Gerar novo access token
            $newAccessToken = $this->jwtManager->generateAccessToken(
                $userId,
                $tenantId,
                $user->getRoles(),
                $tokenFamily
            );

            // Persistir novo token
            $this->storeToken($userId, $tenantId, $newAccessToken, 'access', $tokenFamily);

            $this->logAuthEvent('token_refresh', $userId, 'success', null, $tenantId);

            return [
                'success' => true,
                'token' => $newAccessToken,
                'refresh_token' => $refreshToken,
                'expires_in' => $this->jwtManager->getAccessTokenExpiration(),
            ];
        } catch (\Exception $e) {
            $this->logger->error('Token refresh error', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => 'Token refresh failed',
            ];
        }
    }

    /**
     * {@inheritDoc}
     */
    public function validate(string $token): array
    {
        try {
            $claims = $this->jwtManager->validateToken($token);

            if (!$claims) {
                return [
                    'valid' => false,
                    'error' => 'Invalid or expired token',
                ];
            }

            // Verificar se token foi revogado
            $tokenHash = hash('sha256', $token);
            $authToken = AuthToken::findByHash($tokenHash);

            if ($authToken && $authToken->isRevoked()) {
                return [
                    'valid' => false,
                    'error' => 'Token has been revoked',
                ];
            }

            return [
                'valid' => true,
                'user' => [
                    'id' => $claims['sub'],
                    'tenant_id' => $claims['tenant_id'],
                    'roles' => $claims['roles'] ?? [],
                ],
            ];
        } catch (\Exception $e) {
            return [
                'valid' => false,
                'error' => 'Validation error',
            ];
        }
    }

    /**
     * {@inheritDoc}
     */
    public function getCurrentUser(string $token): ?array
    {
        $validation = $this->validate($token);

        if (!$validation['valid']) {
            return null;
        }

        $userId = $validation['user']['id'];
        $user = User::find($userId);

        if (!$user) {
            return null;
        }

        return [
            'id' => $user->id,
            'email' => $user->email,
            'name' => $user->getFullName(),
            'roles' => $user->getRoles(),
            'tenant_id' => $user->tenant_id,
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function hasPermission(string $token, string $resource, string $action): bool
    {
        $validation = $this->validate($token);

        if (!$validation['valid']) {
            return false;
        }

        $roles = $validation['user']['roles'] ?? [];

        // Verificar permissão por role
        // TODO: Implementar RBAC completo
        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function getPermissions(string $token): array
    {
        $validation = $this->validate($token);

        if (!$validation['valid']) {
            return [];
        }

        // TODO: Implementar RBAC completo
        return [];
    }

    /**
     * {@inheritDoc}
     */
    public function revoke(string $token): bool
    {
        return $this->logout($token);
    }

    /**
     * {@inheritDoc}
     */
    public function isBlacklisted(string $token): bool
    {
        $tokenHash = hash('sha256', $token);
        $authToken = AuthToken::findByHash($tokenHash);

        return $authToken && $authToken->isRevoked();
    }

    /**
     * Armazenar tokens no banco
     */
    private function storeTokens(
        int $userId,
        int $tenantId,
        string $accessToken,
        string $refreshToken,
        string $tokenFamily
    ): void {
        $this->storeToken($userId, $tenantId, $accessToken, 'access', $tokenFamily);
        $this->storeToken($userId, $tenantId, $refreshToken, 'refresh', $tokenFamily);
    }

    /**
     * Armazenar token individual
     */
    private function storeToken(
        int $userId,
        int $tenantId,
        string $token,
        string $tokenType,
        string $tokenFamily
    ): void {
        $claims = $this->jwtManager->extractClaims($token);
        $tokenHash = hash('sha256', $token);

        \DB::insert(
            'INSERT INTO auth_tokens (user_id, tenant_id, token_type, token_hash, token_family, expires_at, ip_address, user_agent) 
             VALUES (?, ?, ?, ?, ?, FROM_UNIXTIME(?), ?, ?)',
            [
                $userId,
                $tenantId,
                $tokenType,
                $tokenHash,
                $tokenFamily,
                $claims['exp'] ?? time(),
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? '',
            ]
        );
    }

    /**
     * Criar sessão
     */
    private function createSession(
        int $userId,
        int $tenantId,
        string $accessToken,
        string $refreshToken
    ): string {
        $sessionId = Uuid::uuid4()->toString();

        \DB::insert(
            'INSERT INTO auth_sessions (user_id, tenant_id, session_id, ip_address, user_agent, last_activity_at, expires_at) 
             VALUES (?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY))',
            [
                $userId,
                $tenantId,
                $sessionId,
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? '',
            ]
        );

        return $sessionId;
    }

    /**
     * Registrar evento de autenticação
     */
    private function logAuthEvent(
        string $eventType,
        ?int $userId,
        string $status,
        ?string $errorMessage = null,
        ?int $tenantId = null
    ): void {
        try {
            \DB::insert(
                'INSERT INTO auth_audit_log (tenant_id, user_id, event_type, status, ip_address, user_agent, error_message) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $tenantId,
                    $userId,
                    $eventType,
                    $status,
                    $_SERVER['REMOTE_ADDR'] ?? '',
                    $_SERVER['HTTP_USER_AGENT'] ?? '',
                    $errorMessage,
                ]
            );
        } catch (\Exception $e) {
            $this->logger->error('Failed to log auth event', [
                'event_type' => $eventType,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Extrair tenant_id do email
     */
    private function extractTenantId(string $email): ?int
    {
        // TODO: Implementar lógica de extração de tenant
        // Por enquanto, retornar 1 como padrão
        return 1;
    }
}
