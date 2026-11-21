<?php
$root = __DIR__;
$phpExe = "D:/phpstudy_pro/Extensions/php/php8.2.9nts/php.exe";

echo "==================== 1. PHP 语法扫描 ====================\n";
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$phpFiles = [];
foreach ($it as $f) {
    if ($f->isFile() && strtolower($f->getExtension()) === 'php') $phpFiles[] = $f->getPathname();
}
sort($phpFiles);
echo "PHP 文件总数: " . count($phpFiles) . "\n";
$syntaxErr = 0;
foreach ($phpFiles as $f) {
    $out = shell_exec(escapeshellarg($phpExe) . " -l " . escapeshellarg($f) . " 2>&1");
    if (strpos($out, 'No syntax errors') === false) {
        echo "❌ " . str_replace($root, '', $f) . "\n   $out\n";
        $syntaxErr++;
    }
}
echo "语法错误: {$syntaxErr}\n\n";

echo "==================== 2. 敏感文件扫描 ====================\n";
$dangerPatterns = [
    '测试/调试' => ['#^_(test|dev|sim|ft|gen|reset|pb|setmail|patch|html2md|audit).*\.php$#i', '#(_test|_dev|_sim|_ft|_gen|_reset|_pb|_setmail|_patch)\.php$#i'],
    '备份文件' => ['#\.bak\.#i', '#\.bak$#i'],
    '临时日志' => ['#\.log$#i', '#\.out\.log$#i', '#\.err\.log$#i'],
    'offset'  => ['#^\.offset#'],
];
foreach ($dangerPatterns as $cat => $pats) {
    $hits = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $f) {
        if (!$f->isFile()) continue;
        $rel = str_replace($root . DIRECTORY_SEPARATOR, '', $f->getPathname());
        $rel = str_replace('\\', '/', $rel);
        foreach ($pats as $pt) if (preg_match($pt, $rel)) { $hits[] = $rel; break; }
    }
    echo "--- $cat (" . count($hits) . ") ---\n";
    foreach (array_slice($hits, 0, 15) as $h) echo "  $h\n";
    if (count($hits) > 15) echo "  ... 还有 " . (count($hits) - 15) . " 个\n";
}
echo "\n";

echo "==================== 3. 硬编码密钥扫描 ====================\n";
$secretPats = [
    'Telegram Token' => '#\b\d{8,12}:[A-Za-z0-9_-]{30,40}\b#',
    'DeepSeek Key'   => '#sk-[A-Za-z0-9]{20,}#',
    'USDT 密码'      => '#***REDACTED***#',
    'BEPUSDT Token'  => '#BEPUSDT_TOKEN#',
];
foreach ($secretPats as $name => $pt) {
    echo "--- $name ---\n";
    $cnt = 0;
    foreach ($phpFiles as $f) {
        // 跳过 config（配置本来就要有）
        if (preg_match('#/config\.php$#', $f)) continue;
        $lines = file($f, FILE_IGNORE_NEW_LINES);
        foreach ($lines as $i => $ln) {
            if (preg_match($pt, $ln)) {
                echo "  " . str_replace($root . DIRECTORY_SEPARATOR, '', $f) . ":" . ($i+1) . " => " . substr(trim($ln), 0, 100) . "\n";
                $cnt++;
                if ($cnt > 10) break 2;
            }
        }
    }
    if ($cnt === 0) echo "  ✅ 无\n";
}
echo "\n";

echo "==================== 4. 危险函数扫描 ====================\n";
$dangerFn = ['eval', 'system', 'exec', 'passthru', 'shell_exec', 'popen', 'proc_open'];
foreach ($dangerFn as $fn) {
    $cnt = 0;
    foreach ($phpFiles as $f) {
        if (strpos(str_replace('\\', '/', $f), '/vendor/') !== false) continue;
        $lines = file($f, FILE_IGNORE_NEW_LINES);
        foreach ($lines as $i => $ln) {
            if (preg_match('#\b' . $fn . '\s*\(#i', $ln)) {
                echo "  $fn => " . str_replace($root . DIRECTORY_SEPARATOR, '', $f) . ":" . ($i+1) . "\n";
                $cnt++;
                if ($cnt > 5) break 2;
            }
        }
    }
    if ($cnt === 0) echo "  ✅ $fn 未使用\n";
}

echo "\n==================== 5. 关键文件清单 ====================\n";
foreach ([
  'includes/lib/Service.php',
  'includes/lib/Order.php',
  'includes/lib/api/Pay.php',
  'telegram/customer_bot.php',
  'telegram/bot.php',
  'telegram/lib/Menu.php',
  'telegram/lib/Commands.php',
  'user/head.php',
  'user/service.php',
  'admin/service.php',
] as $f) {
    $p = $root . '/' . $f;
    echo (file_exists($p) ? "✅" : "❌") . " $f\n";
}