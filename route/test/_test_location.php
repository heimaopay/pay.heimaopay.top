<?php
require_once dirname(__DIR__) . '/config.php';

$testIps = [
    '113.108.182.1'   => '广东电信',
    '223.5.5.5'       => '浙江阿里云',
    '114.114.114.114' => '江苏电信',
    '180.101.49.11'   => '江苏电信',
    '1.1.1.1'         => '海外',
    '8.8.8.8'         => '海外',
];

echo "<h2>IP 归属地测试</h2>";
echo "<table border=1 cellpadding=6 style='border-collapse:collapse'>";
echo "<tr style='background:#eee'><th>IP</th><th>省份</th><th>城市</th><th>运营商</th><th>完整</th></tr>";

foreach ($testIps as $ip => $expect) {
    $loc = IpLocation::lookup($ip);
    echo "<tr>";
    echo "<td>$ip</td>";
    echo "<td>" . htmlspecialchars($loc['province']) . "</td>";
    echo "<td>" . htmlspecialchars($loc['city']) . "</td>";
    echo "<td>" . htmlspecialchars($loc['isp']) . "</td>";
    echo "<td style='color:#888;font-size:12px'>" . htmlspecialchars($loc['raw']) . "</td>";
    echo "</tr>";
}
echo "</table>";