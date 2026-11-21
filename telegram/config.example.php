<?php
// ========== Telegram（支持主机器人 / 客服机器人双模式） ==========
// 使用方式：
//   主机器人：  require config.php（默认 BOT_MODE = main）
//   客服机器人：先 define('BOT_MODE', 'customer'); 再 require config.php
if (!defined('BOT_MODE')) define('BOT_MODE', 'main');

$__botTokens = [
    'main'     => '8882304332:AAEhSKY7PaVlx_3YS7Sq10Xl8PNk3gVkYv4',  // 主机器人
    'customer' => '8366362565:AAENgM6VZvVL4fMk3XCnGokTMMZTvlmtLyQ',  // 客服机器人
];
$__botLogs = [
    'main'     => __DIR__ . '/bot.log',
    'customer' => __DIR__ . '/customer_bot.log',
];

define('BOT_TOKEN', $__botTokens[BOT_MODE]);
define('ADMIN_ID', 7811967320);              // 你的 TG 数字ID
define('NOTIFY_GROUP_ID', -1003700116634);       // 平台通知群 ID

// ========== MySQL（本地开发版 - 已改为 root/root） ==========
define('DB_HOST', 'xindapay-mysql');
define('DB_PORT', 3306);
define('DB_USER', 'YOUR_DB_USER');
define('DB_PASS', 'YOUR_DB_PASSWORD');
define('DB_NAME', 'xindapay');

// ========== Webhook ==========
define('WEBHOOK_SECRET', 'paybot_secret_2026');

// ========== 日志 ==========
define('LOG_FILE', $__botLogs[BOT_MODE]);

function plog($msg) {
    file_put_contents(LOG_FILE, date('Y-m-d H:i:s') . ' | ' . $msg . "\n", FILE_APPEND);
}

// ========== 双向客服 ==========
define('RELAY_ADMINS', '7811967320');       // 接收客户消息的管理员（逗号分隔）
define('RELAY_GROUP',   '-1003700116634');              // 接收客户消息的群
define('RELAY_HINT',    '📩 已收到，客服稍后回复');       // 客户侧提示



// ========== 明细页密钥 ==========
define('CRON_KEY', '428687');
define('SITE_URL', 'https://pay.heimaopay.com');

// ========== 明细页约定密钥（自己改，不要告诉任何人）==========

// ========== BEpusdt ==========
define('BEPUSDT_API_URL', 'http://127.0.0.1:8080');
define('BEPUSDT_TOKEN',   '78DF0A578875A6C1A372A487C2D00839');
define('BEPUSDT_NOTIFY',  'https://pay.heimaopay.com/telegram/usdt_callback.php');
define('BEPUSDT_REDIRECT','https://pay.heimaopay.com/');
define('DEMO_PRICE_USDT', 5);

// ========== TG 快捷注册 ==========
define('REG_RECHARGE_USDT', 300);
define('REG_RECHARGE_RATE', 6.68);

// ========== DeepSeek AI 客服 ==========
define('DEEPSEEK_API_KEY', 'sk-de7461aaf1344bf8ab8d03db136927f8');
define('DEEPSEEK_MODEL',   'deepseek-chat');
define('DEEPSEEK_ENABLED', true);   // true=开启AI自动回复，false=纯人工   // USDT 兑 CNY 汇率


function botlog($bot, $upd) {
    try {
        $tgId = 0; $username = ''; $content = ''; $action = 'other';
        if (isset($upd['message'])) {
            $m = $upd['message'];
            $tgId = $m['from']['id'] ?? 0;
            $username = $m['from']['username'] ?? '';
            $content = $m['text'] ?? ($m['caption'] ?? '[non-text]');
            $action = (strpos($content, '/') === 0) ? 'command' : 'message';
        } elseif (isset($upd['callback_query'])) {
            $cq = $upd['callback_query'];
            $tgId = $cq['from']['id'] ?? 0;
            $username = $cq['from']['username'] ?? '';
            $content = $cq['data'] ?? '';
            $action = 'callback';
        }
        $updateId = $upd['update_id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $line = date('Y-m-d H:i:s') . " | [" . $bot . "] tg=" . $tgId . " user=" . $username . " action=" . $action . " update=" . $updateId . " content=" . mb_substr($content, 0, 500) . PHP_EOL;
        @file_put_contents(__DIR__ . "/bot_call_" . $bot . ".log", $line, FILE_APPEND);
        if (class_exists('DB')) {
            DB::exec("INSERT INTO pay_bot_log (bot,tg_id,username,action,content,update_id,ip) VALUES (?,?,?,?,?,?,?)",
                [$bot, $tgId, $username, $action, mb_substr($content, 0, 500), $updateId, $ip]);
        }
    } catch (Exception $e) {}
}

require_once __DIR__ . '/secrets.php';
