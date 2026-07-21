<?php

namespace Voxel\IntegrationCenter\Contracts;

/**
 * Interface para o serviço de autenticação centralizado
 * 
 * Define o contrato para autenticação, autorização e gerenciamento
 * de tokens JWT no Integration Center.
 */
interface AuthServiceInterface
{
    /**
     * Autenticar usuário com credenciais
     * 
     * @param string $email Email do usuário
     * @param string $password Senha do usuário
     * @return array ['success' => bool, 'token' => string, 'refresh_token' => string, 'user' => array]
     */
    public function login(string $email, string $password): array;

    /**
     * Fazer logout do usuário
     * 
     * @param string $token JWT token
     * @return bool
     */
    public function logout(string $token): bool;

    /**
     * Renovar token JWT
     * 
     * @param string $refreshToken Refresh token
     * @return array ['success' => bool, 'token' => string, 'refresh_token' => string]
     */
    public function refresh(string $refreshToken): array;

    /**
     * Validar token JWT
     * 
     * @param string $token JWT token
     * @return array ['valid' => bool, 'user' => array, 'error' => string]
     */
    public function validate(string $token): array;

    /**
     * Obter usuário atual
     * 
     * @param string $token JWT token
     * @return array|null Dados do usuário ou null se inválido
     */
    public function getCurrentUser(string $token): ?array;

    /**
     * Verificar se usuário tem permissão
     * 
     * @param string $token JWT token
     * @param string $resource Recurso (ex: 'studies')
     * @param string $action Ação (ex: 'read', 'write', 'delete')
     * @return bool
     */
    public function hasPermission(string $token, string $resource, string $action): bool;

    /**
     * Obter permissões do usuário
     * 
     * @param string $token JWT token
     * @return array Lista de permissões
     */
    public function getPermissions(string $token): array;

    /**
     * Revogar token
     * 
     * @param string $token JWT token
     * @return bool
     */
    public function revoke(string $token): bool;

    /**
     * Verificar se token está na blacklist
     * 
     * @param string $token JWT token
     * @return bool
     */
    public function isBlacklisted(string $token): bool;
}
