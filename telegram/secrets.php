<?php
/**
 * 集中密钥文件（不应被直接 HTTP 访问）
 * 使用：require_once __DIR__ . '/[相对路径]/telegram/secrets.php';
 * 或直接 require_once __DIR__ . '/secrets.php';（config.php 内）
 */
if (PHP_SAPI !== 'cli' && basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(404);
    exit('Not Found');
}

if (!defined('SANDBOX_BOT_TOKEN')) {
    define('SANDBOX_BOT_TOKEN', '8793986178:AAEqi4hZ5DsQdS7gQky2UjT5qlCN_mnpPQQ');
}
if (!defined('DEEPSEEK_API_KEY')) {
    define('DEEPSEEK_API_KEY', 'sk-de7461aaf1344bf8ab8d03db136927f8');
}