<?php

/**
 * Rotas de Autenticação — VOXEL Integration Center
 * 
 * Define endpoints públicos e protegidos para autenticação
 * centralizada com JWT.
 */

use Voxel\IntegrationCenter\Controllers\AuthController;

// Instanciar controlador
$authController = new AuthController();

// Rotas públicas (sem autenticação)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SERVER['PATH_INFO'] === '/api/v1/auth/login') {
    $authController->login();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SERVER['PATH_INFO'] === '/api/v1/auth/refresh') {
    $authController->refresh();
    exit;
}

// Rotas protegidas (com autenticação)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SERVER['PATH_INFO'] === '/api/v1/auth/logout') {
    // Middleware de autenticação
    if (!validateToken()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }

    $authController->logout();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $_SERVER['PATH_INFO'] === '/api/v1/auth/validate') {
    $authController->validate();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $_SERVER['PATH_INFO'] === '/api/v1/auth/me') {
    // Middleware de autenticação
    if (!validateToken()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }

    $authController->me();
    exit;
}

/**
 * Validar token JWT
 * 
 * @return bool
 */
function validateToken(): bool
{
    $headers = getallheaders();

    if (!isset($headers['Authorization'])) {
        return false;
    }

    $authHeader = $headers['Authorization'];

    if (!preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
        return false;
    }

    $token = $matches[1];

    // TODO: Validar token usando AuthenticationService
    return !empty($token);
}
