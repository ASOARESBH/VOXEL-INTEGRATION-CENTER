<?php

namespace Voxel\IntegrationCenter\Auth;

use Voxel\IntegrationCenter\Core\Logger;
use Ramsey\Uuid\Uuid;

/**
 * JWT Manager — Gerenciamento de tokens JWT
 * 
 * Implementa geração, validação e renovação de tokens JWT
 * com suporte a refresh tokens e detecção de token reuse.
 */
class JWTManager
{
    private string $secret;
    private int $accessTokenExpiration;
    private int $refreshTokenExpiration;
    private Logger $logger;

    /**
     * Construtor
     * 
     * @param string $secret Chave secreta para assinar tokens
     * @param int $accessTokenExpiration Expiração do access token em segundos (padrão: 3600 = 1 hora)
     * @param int $refreshTokenExpiration Expiração do refresh token em segundos (padrão: 2592000 = 30 dias)
     */
    public function __construct(
        string $secret,
        int $accessTokenExpiration = 3600,
        int $refreshTokenExpiration = 2592000
    ) {
        $this->secret = $secret;
        $this->accessTokenExpiration = $accessTokenExpiration;
        $this->refreshTokenExpiration = $refreshTokenExpiration;
        $this->logger = new Logger();
    }

    /**
     * Gerar access token
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param array $roles Roles do usuário
     * @param string $tokenFamily UUID da família de tokens (para refresh)
     * @return string Token JWT
     */
    public function generateAccessToken(
        int $userId,
        int $tenantId,
        array $roles = [],
        string $tokenFamily = ''
    ): string {
        if (empty($tokenFamily)) {
            $tokenFamily = Uuid::uuid4()->toString();
        }

        $now = time();
        $exp = $now + $this->accessTokenExpiration;

        $payload = [
            'iat' => $now,
            'exp' => $exp,
            'sub' => $userId,
            'tenant_id' => $tenantId,
            'type' => 'access',
            'roles' => $roles,
            'family' => $tokenFamily,
            'jti' => Uuid::uuid4()->toString(),
        ];

        return $this->encode($payload);
    }

    /**
     * Gerar refresh token
     * 
     * @param int $userId ID do usuário
     * @param int $tenantId ID do tenant
     * @param string $tokenFamily UUID da família de tokens
     * @return string Token JWT
     */
    public function generateRefreshToken(
        int $userId,
        int $tenantId,
        string $tokenFamily = ''
    ): string {
        if (empty($tokenFamily)) {
            $tokenFamily = Uuid::uuid4()->toString();
        }

        $now = time();
        $exp = $now + $this->refreshTokenExpiration;

        $payload = [
            'iat' => $now,
            'exp' => $exp,
            'sub' => $userId,
            'tenant_id' => $tenantId,
            'type' => 'refresh',
            'family' => $tokenFamily,
            'jti' => Uuid::uuid4()->toString(),
        ];

        return $this->encode($payload);
    }

    /**
     * Validar token
     * 
     * @param string $token Token JWT
     * @return array|null Payload decodificado ou null se inválido
     */
    public function validateToken(string $token): ?array
    {
        try {
            $parts = explode('.', $token);

            if (count($parts) !== 3) {
                return null;
            }

            $payload = $this->decode($token);

            // Verificar expiração
            if ($payload['exp'] < time()) {
                $this->logger->warning('Token expirado', [
                    'user_id' => $payload['sub'] ?? null,
                    'exp' => $payload['exp'],
                ]);
                return null;
            }

            return $payload;
        } catch (\Exception $e) {
            $this->logger->error('Erro ao validar token', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Extrair claims do token sem validação de assinatura
     * 
     * @param string $token Token JWT
     * @return array|null Claims ou null se inválido
     */
    public function extractClaims(string $token): ?array
    {
        try {
            $parts = explode('.', $token);

            if (count($parts) !== 3) {
                return null;
            }

            $payload = json_decode(
                base64_decode(strtr($parts[1], '-_', '+/')),
                true
            );

            return $payload;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Codificar payload em JWT
     * 
     * @param array $payload Dados a codificar
     * @return string Token JWT
     */
    private function encode(array $payload): string
    {
        $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
        $payload = json_encode($payload);

        $headerEncoded = $this->base64UrlEncode($header);
        $payloadEncoded = $this->base64UrlEncode($payload);

        $signature = hash_hmac(
            'sha256',
            "{$headerEncoded}.{$payloadEncoded}",
            $this->secret,
            true
        );
        $signatureEncoded = $this->base64UrlEncode($signature);

        return "{$headerEncoded}.{$payloadEncoded}.{$signatureEncoded}";
    }

    /**
     * Decodificar e validar JWT
     * 
     * @param string $token Token JWT
     * @return array Payload decodificado
     * @throws \Exception Se token inválido
     */
    private function decode(string $token): array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new \Exception('Token format invalid');
        }

        $headerEncoded = $parts[0];
        $payloadEncoded = $parts[1];
        $signatureEncoded = $parts[2];

        // Validar assinatura
        $expectedSignature = hash_hmac(
            'sha256',
            "{$headerEncoded}.{$payloadEncoded}",
            $this->secret,
            true
        );
        $expectedSignatureEncoded = $this->base64UrlEncode($expectedSignature);

        if (!hash_equals($signatureEncoded, $expectedSignatureEncoded)) {
            throw new \Exception('Signature invalid');
        }

        $payload = json_decode(
            base64_decode(strtr($payloadEncoded, '-_', '+/')),
            true
        );

        return $payload;
    }

    /**
     * Codificar em Base64 URL-safe
     * 
     * @param string $data Dados a codificar
     * @return string
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Obter tempo de expiração do access token
     * 
     * @return int Segundos
     */
    public function getAccessTokenExpiration(): int
    {
        return $this->accessTokenExpiration;
    }

    /**
     * Obter tempo de expiração do refresh token
     * 
     * @return int Segundos
     */
    public function getRefreshTokenExpiration(): int
    {
        return $this->refreshTokenExpiration;
    }
}
