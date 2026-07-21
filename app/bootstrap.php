<?php

/**
 * VOXEL Integration Center — Bootstrap
 * 
 * Inicializa a aplicação, carrega configurações e prepara
 * o ambiente para execução.
 */

// Definir timezone
date_default_timezone_set('America/Sao_Paulo');

// Definir error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Carregar variáveis de ambiente
if (file_exists(__DIR__ . '/../.env')) {
    $dotenv = \Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
}

// Definir constantes
define('APP_NAME', $_ENV['APP_NAME'] ?? 'VOXEL Integration Center');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'production');
define('APP_DEBUG', $_ENV['APP_DEBUG'] === 'true');
define('APP_URL', $_ENV['APP_URL'] ?? 'http://localhost:8080');
define('APP_TIMEZONE', $_ENV['APP_TIMEZONE'] ?? 'America/Sao_Paulo');

// Definir caminhos
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');
define('DATABASE_PATH', BASE_PATH . '/database');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('LOGS_PATH', STORAGE_PATH . '/logs');

// Criar diretórios se não existirem
foreach ([STORAGE_PATH, LOGS_PATH] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Autoloader
require_once BASE_PATH . '/vendor/autoload.php';

// Inicializar aplicação
$app = new \Voxel\IntegrationCenter\Core\Application();

return $app;
