<?php
include("../includes/common.php");
if($islogin2==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title='对账单管理';
include './head.php';

$msg = ''; $msgType = 'info';

// ============================================================
// 工具：检测账单类型
// ============================================================
function detectBillType($headerLine) {
    if (strpos($headerLine, '交易时间') !== false && strpos($headerLine, '交易分类') !== false) return 'alipay';
    if (strpos($headerLine, '交易时间') !== false && strpos($headerLine, '交易类型') !== false) return 'wechat';
    if (strpos($headerLine, '交易时间') !== false && (strpos($headerLine, '商户订单') !== false || strpos($headerLine, '支付方式') !== false)) return 'leshua';
    if (strpos($headerLine, '交易时间') !== false || strpos($headerLine, '支付时间') !== false) return 'general';
    return null;
}

// ============================================================
// 工具：CSV 内容 → 二维数组
// ============================================================
function csvToRows($content) {
    if (!mb_check_encoding($content, 'UTF-8')) {
        foreach (['GBK','GB18030','BIG5'] as $enc) {
            $try = @mb_convert_encoding($content, 'UTF-8', $enc);
            if ($try && mb_check_encoding($try, 'UTF-8')) { $content = $try; break; }
        }
    }
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    $content = str_replace("\r\n", "\n", $content);
    $lines = explode("\n", $content);
    $rows = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $sep = (strpos($line, "\t") !== false) ? "\t" : ",";
        $cols = str_getcsv($line, $sep);
        $cols = array_map(function($v){ return trim($v, " \t\"'"); }, $cols);
        $rows[] = $cols;
    }
    return $rows;
}

// ============================================================
// 工具：XLSX → 二维数组（内嵌实现，不依赖外部库）
// ============================================================
function xlsxToRows($filepath) {
    if (!class_exists('ZipArchive')) return null;
    $zip = new ZipArchive();
    if ($zip->open($filepath) !== true) return null;

    // 1. 共享字符串
    $sharedStrings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml) {
        $ss = @simplexml_load_string($ssXml);
        if ($ss && isset($ss->si)) {
            foreach ($ss->si as $si) {
                if (isset($si->r)) {
                    $text = '';
                    foreach ($si->r as $r) $text .= (string)$r->t;
                    $sharedStrings[] = $text;
                } else {
                    $sharedStrings[] = (string)$si->t;
                }
            }
        }
    }

    // 2. 工作表
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    if (!$sheetXml) {
        for ($i = 2; $i <= 10; $i++) {
            $sheetXml = $zip->getFromName("xl/worksheets/sheet{$i}.xml");
            if ($sheetXml) break;
        }
    }
    $zip->close();

    if (!$sheetXml) return null;
    $sheet = @simplexml_load_string($sheetXml);
    if (!$sheet) return null;

    $rows = [];
    foreach ($sheet->sheetData->row as $row) {
        $rowData = [];
        foreach ($row->c as $c) {
            $t = (string)$c['t'];
            $v = (string)$c->v;
            if ($t === 's') {
                $rowData[] = $sharedStrings[(int)$v] ?? '';
            } elseif ($t === 'inlineStr') {
                $rowData[] = (string)$c->is->t;
            } else {
                $rowData[] = $v;
            }
        }
        if (!empty($rowData)) $rows[] = $rowData;
    }
    return $rows;
}

// ============================================================
// 核心：解析二维数组 → 入库
// ============================================================
function parseRows($rows, $uid, $DB, $batchId) {
    if (empty($rows)) return ['count'=>0, 'skip'=>0, 'type'=>null];

    // 找表头行（前 20 行里找）
    $headerIdx = -1;
    for ($i = 0; $i < min(20, count($rows)); $i++) {
        $line = implode(',', $rows[$i]);
        if (strpos($line, '交易时间') !== false || strpos($line, '支付时间') !== false) {
            $headerIdx = $i; break;
        }
    }
    if ($headerIdx < 0) return ['count'=>0, 'skip'=>0, 'type'=>null];

    $headerRow = $rows[$headerIdx];
    $billType = detectBillType(implode(',', $headerRow));

    $headerMap = [];
    foreach ($headerRow as $idx => $name) {
        $name = trim($name);
        if ($name !== '') $headerMap[$name] = $idx;
    }

    $findIdx = function($names) use ($headerMap) {
        foreach ((array)$names as $n) if (isset($headerMap[$n])) return $headerMap[$n];
        return -1;
    };

    $iTime  = $findIdx(['交易时间','支付时间','创建时间']);
    $iCat   = $findIdx(['交易分类','交易类型','业务类型']);
    $iCnt   = $findIdx(['交易对方','对方','付款方']);
    $iCntAc = $findIdx(['对方账号','付款账号']);
    $iProd  = $findIdx(['商品说明','商品','商品名称','产品名称']);
    $iDir   = $findIdx(['收/支','收支类型','资金流向']);
    $iAmt   = $findIdx(['金额','金额(元)','交易金额','订单金额','实付金额']);
    $iPay   = $findIdx(['收/付款方式','支付方式','付款方式']);
    $iSt    = $findIdx(['交易状态','当前状态','订单状态','状态']);
    $iAli   = $findIdx(['交易订单号','交易单号','平台订单号','支付宝交易号','第三方订单号']);
    $iMch   = $findIdx(['商家订单号','商户单号','商户订单号']);
    $iRem   = $findIdx(['备注','商品备注']);

    $count = 0; $skip = 0;
    for ($i = $headerIdx + 1; $i < count($rows); $i++) {
        $row = $rows[$i];
        if (empty($row) || count($row) < 3) { $skip++; continue; }

        $get = function($idx) use ($row) { return $idx >= 0 ? ($row[$idx] ?? '') : ''; };

        $tradeTime = $get($iTime);
        if (!$tradeTime || !preg_match('/\d{4}[-\/]\d{1,2}[-\/]\d{1,2}/', $tradeTime)) { $skip++; continue; }
        $tradeTime = str_replace('/', '-', $tradeTime);

        $category  = $get($iCat);
        $counter   = $get($iCnt);
        $counterAc = $get($iCntAc);
        $product   = $get($iProd);
        $direction = $get($iDir);
        $amountStr = $get($iAmt);
        $payMethod = $get($iPay);
        $status    = $get($iSt);
        $aliTrade  = $get($iAli);
        $mchTrade  = $get($iMch);
        $remark    = $get($iRem);

        $amount = floatval(preg_replace('/[^\d.]/', '', $amountStr));
        if ($amount <= 0) { $skip++; continue; }

        if ($direction && strpos($direction, '收') === false && strpos($direction, '入') === false) {
            $skip++; continue;
        }

        try {
            $DB->exec(
                "INSERT INTO pay_alipay_bill
                 (uid, trade_time, category, counterparty, counterparty_account, product,
                  direction, amount, pay_method, trade_status, alipay_trade_no, merchant_trade_no,
                  remark, batch_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$uid, $tradeTime, $category, $counter, $counterAc, $product,
                 $direction ?: '收入', $amount, $payMethod, $status, $aliTrade, $mchTrade,
                 $remark, $batchId]
            );
            $count++;
        } catch (Exception $e) { $skip++; }
    }
    return ['count'=>$count, 'skip'=>$skip, 'type'=>$billType];
}

// ============================================================
// 处理上传
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv'])) {
    $f = $_FILES['csv'];
    $password = $_POST['zip_password'] ?? '';

    if ($f['error'] !== UPLOAD_ERR_OK) {
        $msg = '上传失败：错误码 ' . $f['error'];
        $msgType = 'danger';
    } else {
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $batchId = date('YmdHis') . rand(100, 999);
        $totalCount = 0; $totalSkip = 0; $fileCount = 0; $typeName = '';

        // ============ ZIP ============
        if ($ext === 'zip') {
            if (!class_exists('ZipArchive')) {
                $msg = '服务器未安装 zip 扩展'; $msgType = 'danger';
            } else {
                $zip = new ZipArchive();
                if ($zip->open($f['tmp_name']) !== true) {
                    $msg = '无法打开 zip 文件'; $msgType = 'danger';
                } else {
                    if ($password !== '') $zip->setPassword($password);
                    $found = false;
                    $needPwd = false;

                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $entry = $zip->getNameIndex($i);
                        if (strpos($entry, '__MACOSX') !== false) continue;
                        if (basename($entry) === '.DS_Store') continue;
                        $eExt = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                        if (!in_array($eExt, ['csv','txt','xlsx','xls'])) continue;

                        $content = $zip->getFromIndex($i);
                        if ($content === false) { $needPwd = true; continue; }
                        if ($content === '') continue;

                        // 解析
                        if ($eExt === 'xlsx') {
                            $tmp = tempnam(sys_get_temp_dir(), 'bill_');
                            file_put_contents($tmp, $content);
                            $rows = xlsxToRows($tmp);
                            @unlink($tmp);
                        } else {
                            $rows = csvToRows($content);
                        }
                        if (!$rows) continue;

                        $r = parseRows($rows, $uid, $DB, $batchId);
                        if ($r['count'] > 0) {
                            $found = true;
                            $fileCount++;
                            $totalCount += $r['count'];
                            $totalSkip  += $r['skip'];
                            $typeName = $r['type'];
                        }
                    }
                    $zip->close();

                    if (!$found) {
                        if ($needPwd && $password === '') {
                            $msg = '📛 检测到这是<b>加密 zip</b>，请在下方输入框中填写<b>解压密码</b>后重新上传<br><small style="color:#999;">微信账单密码在微信"服务通知"里，支付宝账单无密码</small>';
                            $msgType = 'warning';
                        } elseif ($password !== '' && !$found) {
                            $msg = '❌ 解压后未找到有效数据，请确认密码是否正确';
                            $msgType = 'danger';
                        } else {
                            $msg = 'zip 里没找到有效的 CSV / XLSX 账单文件';
                            $msgType = 'danger';
                        }
                    } else {
                        $tn = ['alipay'=>'支付宝','wechat'=>'微信','leshua'=>'聚合码','general'=>'通用'][$typeName] ?? '账单';
                        $msg = "✅ 从 zip 解压 {$fileCount} 个文件，识别为【<b>{$tn}</b>】<br>成功入库 <b>{$totalCount}</b> 条，跳过 {$totalSkip} 条<br>批次号：<code>{$batchId}</code>";
                        $msgType = 'success';
                    }
                }
            }
        }
        // ============ XLSX ============
        elseif ($ext === 'xlsx') {
            $rows = xlsxToRows($f['tmp_name']);
            if (!$rows) {
                $msg = 'xlsx 解析失败'; $msgType = 'danger';
            } else {
                $r = parseRows($rows, $uid, $DB, $batchId);
                if ($r['count'] > 0) {
                    $tn = ['alipay'=>'支付宝','wechat'=>'微信','leshua'=>'聚合码','general'=>'通用'][$r['type']] ?? '账单';
                    $msg = "✅ 识别为【<b>{$tn}</b>】<br>成功入库 <b>{$r['count']}</b> 条，跳过 {$r['skip']} 条<br>批次号：<code>{$batchId}</code>";
                    $msgType = 'success';
                } else {
                    $msg = '未找到有效数据，请确认 xlsx 表头包含"交易时间"'; $msgType = 'danger';
                }
            }
        }
        // ============ XLS（老版 Excel，需另存） ============
        elseif ($ext === 'xls') {
            $msg = '❌ 不支持 .xls 老版格式，请用 Excel 打开后<b>另存为 .xlsx</b> 再上传';
            $msgType = 'warning';
        }
        // ============ CSV / TXT ============
        else {
            $content = file_get_contents($f['tmp_name']);
            $rows = csvToRows($content);
            if (!$rows) {
                $msg = '文件为空或格式错误'; $msgType = 'danger';
            } else {
                $r = parseRows($rows, $uid, $DB, $batchId);
                if ($r['count'] > 0) {
                    $tn = ['alipay'=>'支付宝','wechat'=>'微信','leshua'=>'聚合码','general'=>'通用'][$r['type']] ?? '账单';
                    $msg = "✅ 识别为【<b>{$tn}</b>】<br>成功入库 <b>{$r['count']}</b> 条，跳过 {$r['skip']} 条<br>批次号：<code>{$batchId}</code>";
                    $msgType = 'success';
                } else {
                    $msg = '未找到有效数据，请确认 CSV 表头包含"交易时间"'; $msgType = 'danger';
                }
            }
        }
    }
}

$totalBill = $DB->getColumn("SELECT COUNT(*) FROM pay_alipay_bill WHERE uid=?", [$uid]);
$todayBill = $DB->getColumn("SELECT COUNT(*) FROM pay_alipay_bill WHERE uid=? AND DATE(trade_time)=CURDATE()", [$uid]);
$unmatched = $DB->getColumn("SELECT COUNT(*) FROM pay_alipay_bill WHERE uid=? AND match_status=0", [$uid]);
?>
<style>
.bill-tabs{display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;}
.bill-tab{padding:12px 20px;background:#fff;border:2px solid #eef0f3;border-radius:10px;cursor:pointer;transition:.2s;font-size:14px;flex:1;min-width:130px;text-align:center;}
.bill-tab:hover{border-color:#1677ff;transform:translateY(-2px);}
.bill-tab.active{border-color:#1677ff;background:#f0f6ff;box-shadow:0 4px 12px rgba(22,119,255,.1);}
.bill-tab i{font-size:24px;display:block;margin-bottom:6px;color:#1677ff;}
.bill-tab .name{font-weight:600;color:#1f2d3d;}
.guide-panel{display:none;background:#fff;border-radius:12px;padding:24px;box-shadow:0 2px 8px rgba(0,0,0,.04);margin-bottom:20px;}
.guide-panel.active{display:block;}
.guide-panel h3{margin:0 0 16px;font-size:16px;font-weight:600;}
.guide-panel ol{margin:0;padding-left:22px;line-height:2;color:#555;font-size:14px;}
.guide-panel code{background:#f0f6ff;color:#1677ff;padding:2px 6px;border-radius:4px;font-size:12px;}
.guide-panel .note{background:#fffbe6;border-left:4px solid #faad14;padding:12px 16px;border-radius:6px;margin-top:14px;font-size:13px;color:#866800;line-height:1.7;}
.stat-row{display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;}
.stat-card{flex:1;min-width:140px;background:#fff;border-radius:10px;padding:18px;box-shadow:0 1px 4px rgba(0,0,0,.04);}
.stat-card .lbl{color:#999;font-size:12px;}
.stat-card .val{font-size:26px;font-weight:bold;margin-top:8px;color:#333;}
.drop-zone{border:2px dashed #cbd5e0;border-radius:14px;padding:48px 24px;text-align:center;background:#fafbfc;cursor:pointer;transition:.25s;}
.drop-zone:hover,.drop-zone.dragging{border-color:#1677ff;background:#f0f6ff;transform:translateY(-2px);box-shadow:0 8px 24px rgba(22,119,255,.1);}
.drop-zone i{font-size:56px;color:#1677ff;margin-bottom:12px;display:block;}
.drop-zone .main-text{font-size:16px;color:#1f2d3d;font-weight:500;}
.drop-zone .sub-text{font-size:13px;color:#999;margin-top:6px;}
.format-badges{display:flex;gap:8px;justify-content:center;margin-top:12px;flex-wrap:wrap;}
.format-badge{background:#f0f6ff;color:#1677ff;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:500;}
.pwd-box{display:none;margin-top:16px;padding:16px;background:#fff7e6;border-radius:10px;border:1px solid #ffd591;}
.pwd-box label{font-weight:600;color:#874d00;display:block;margin-bottom:8px;}
.pwd-box input{width:100%;padding:10px 14px;border:1px solid #ffd591;border-radius:6px;font-size:14px;}
.pwd-box .hint{font-size:12px;color:#ad6800;margin-top:8px;line-height:1.6;}
</style>

<div id="content" class="app-content" role="main">
  <div class="app-content-body">
    <div class="bg-light lter b-b wrapper-md hidden-print">
      <h1 class="m-n font-thin h3">对账单管理</h1>
      <small style="color:#999;">上传收款平台账单，与系统订单自动对账</small>
    </div>
    <div class="wrapper-md control">

      <?php if($msg): ?>
      <div class="alert alert-<?php echo $msgType; ?>"><?php echo $msg; ?></div>
      <?php endif; ?>

      <h3 style="margin:0 0 16px;font-weight:600;">📖 选择你的收款平台，看导出教程</h3>
      <div class="bill-tabs">
        <div class="bill-tab active" data-tab="alipay"><i class="fa fa-bold" style="color:#1677ff;">A</i><div class="name">支付宝</div></div>
        <div class="bill-tab" data-tab="wechat"><i class="fa fa-wechat" style="color:#07c160;"></i><div class="name">微信</div></div>
        <div class="bill-tab" data-tab="leshua"><i class="fa fa-qrcode" style="color:#ff6b00;"></i><div class="name">聚合码</div></div>
        <div class="bill-tab" data-tab="other"><i class="fa fa-ellipsis-h" style="color:#999;"></i><div class="name">其他平台</div></div>
      </div>

      <div class="guide-panel active" id="guide-alipay">
        <h3>🅰️ 支付宝账单导出</h3>
        <ol>
          <li>支付宝 App → 【<code>我的</code>】→ 【<code>账单</code>】</li>
          <li>右上角 <code>···</code> → 【<code>开具交易流水证明</code>】→ 【<code>用于个人对账</code>】</li>
          <li>选时间范围 → 填邮箱 → 提交</li>
          <li>邮件收到 <b>zip 压缩包（无密码）</b>，<b>直接上传</b>即可 <span class="format-badge">ZIP</span></li>
        </ol>
      </div>

      <div class="guide-panel" id="guide-wechat">
        <h3>💚 微信账单导出</h3>
        <ol>
          <li>微信 → 【<code>我</code>】→ 【<code>服务</code>】→ 【<code>钱包</code>】→ 【<code>账单</code>】</li>
          <li>右上角 <code>···</code> → 【<code>常见问题</code>】→ 【<code>下载账单</code>】</li>
          <li>选【<code>用于个人对账</code>】→ 选时间 → 填邮箱</li>
          <li>邮件收到 <b>加密 zip</b>，<b>解压密码</b>在微信"<b>服务通知</b>"里</li>
          <li>回到本页，上传 zip 时填入密码 <span class="format-badge">ZIP + 密码</span></li>
        </ol>
        <div class="note">⚠️ 微信的 zip 有密码，可以：<b>① 上传 zip + 填密码</b>（推荐）；<b>② 本地解压后上传 CSV</b>。</div>
      </div>

      <div class="guide-panel" id="guide-leshua">
        <h3>🟠 聚合码账单导出（乐刷/宜收宝/收钱吧等）</h3>
        <ol>
          <li>登录聚合支付服务商后台（如 leshua.net 或 App）</li>
          <li>【<code>交易管理</code>】/【<code>对账中心</code>】</li>
          <li>选时间范围 → 点【<code>导出对账单</code>】</li>
          <li>通常下载 <b>Excel (.xlsx)</b>，<b>直接上传</b>即可 <span class="format-badge">XLSX</span></li>
        </ol>
      </div>

      <div class="guide-panel" id="guide-other">
        <h3>❓ 其他平台</h3>
        <ol>
          <li>登录对应平台商户后台 → 【<code>交易明细</code>】/【<code>对账单</code>】</li>
          <li>导出为 CSV / Excel / ZIP</li>
          <li>本系统支持 <span class="format-badge">CSV</span> <span class="format-badge">TXT</span> <span class="format-badge">ZIP</span> <span class="format-badge">XLSX</span></li>
        </ol>
      </div>

      <div class="stat-row">
        <div class="stat-card"><div class="lbl">已导入账单</div><div class="val"><?php echo $totalBill; ?> 条</div></div>
        <div class="stat-card"><div class="lbl">今日账单</div><div class="val"><?php echo $todayBill; ?> 条</div></div>
        <div class="stat-card"><div class="lbl">未匹配</div><div class="val" style="color:#e74c3c;"><?php echo $unmatched; ?> 条</div></div>
      </div>

      <div class="panel panel-default">
        <div class="panel-heading font-bold">
          <h3 class="panel-title"><i class="fa fa-upload"></i> 上传账单</h3>
        </div>
        <div class="panel-body">
          <form method="POST" enctype="multipart/form-data" id="uploadForm">
            <div class="drop-zone" id="dropZone">
              <i class="fa fa-cloud-upload"></i>
              <div class="main-text">拖拽文件到这里</div>
              <div class="sub-text">或点击此处选择文件</div>
              <div class="format-badges">
                <span class="format-badge">CSV</span>
                <span class="format-badge">TXT</span>
                <span class="format-badge">ZIP</span>
                <span class="format-badge">XLSX</span>
              </div>
              <input type="file" name="csv" id="fileInput" accept=".csv,.txt,.zip,.xlsx" style="display:none;">
            </div>

            <div class="pwd-box" id="pwdBox">
              <label>🔒 请输入解压密码</label>
              <input type="text" name="zip_password" id="zipPassword" placeholder="微信账单密码（在微信"服务通知"里）" autocomplete="off">
              <div class="hint">💡 微信账单的 zip 有密码，密码会发到你的<b>微信服务通知</b>里，复制过来粘贴即可。支付宝账单无密码，留空即可。</div>
            </div>

            <div id="fileName" style="margin-top:14px;color:#1677ff;text-align:center;font-weight:500;"></div>
            <div style="text-align:center;margin-top:20px;">
              <button type="submit" class="btn btn-primary btn-lg" id="submitBtn" disabled>
                <i class="fa fa-upload"></i> 上传并解析
              </button>
            </div>
          </form>
        </div>
      </div>

      <?php
      $batches = $DB->getAll("SELECT batch_id, COUNT(*) AS cnt, MIN(addtime) AS t FROM pay_alipay_bill WHERE uid=? GROUP BY batch_id ORDER BY id DESC LIMIT 5", [$uid]);
      if ($batches):
      ?>
      <div class="panel panel-default">
        <div class="panel-heading font-bold"><h3 class="panel-title">最近上传记录</h3></div>
        <table class="table table-striped table-hover">
          <thead><tr><th>批次号</th><th>条数</th><th>上传时间</th><th>操作</th></tr></thead>
          <tbody>
            <?php foreach ($batches as $b): ?>
            <tr>
              <td><code><?php echo htmlspecialchars($b['batch_id']); ?></code></td>
              <td><?php echo $b['cnt']; ?> 条</td>
              <td><?php echo $b['t']; ?></td>
              <td><a href="./bill_detail.php?batch_id=<?php echo urlencode($b['batch_id']); ?>" class="btn btn-xs btn-default"><i class="fa fa-eye"></i> 查看</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

      <div style="margin-top:20px;text-align:center;">
        <a href="./bill_reconcile.php" class="btn btn-success btn-lg"><i class="fa fa-balance-scale"></i> 开始对账</a>
      </div>

    </div>
  </div>
</div>

<script src="<?php echo $cdnpublic?>layer/3.1.1/layer.js"></script>
<script>
document.querySelectorAll('.bill-tab').forEach(function(tab){
  tab.addEventListener('click', function(){
    document.querySelectorAll('.bill-tab').forEach(function(t){t.classList.remove('active');});
    document.querySelectorAll('.guide-panel').forEach(function(p){p.classList.remove('active');});
    this.classList.add('active');
    document.getElementById('guide-' + this.getAttribute('data-tab')).classList.add('active');
  });
});

var dz = document.getElementById('dropZone');
var fi = document.getElementById('fileInput');
var fn = document.getElementById('fileName');
var sb = document.getElementById('submitBtn');
var pwdBox = document.getElementById('pwdBox');

dz.addEventListener('click', function(){ fi.click(); });
dz.addEventListener('dragover', function(e){ e.preventDefault(); dz.classList.add('dragging'); });
dz.addEventListener('dragleave', function(){ dz.classList.remove('dragging'); });
dz.addEventListener('drop', function(e){
  e.preventDefault(); dz.classList.remove('dragging');
  if (e.dataTransfer.files.length) { fi.files = e.dataTransfer.files; showFile(); }
});
fi.addEventListener('change', showFile);

function showFile(){
  if (fi.files.length) {
    var f = fi.files[0];
    if (!/\.(csv|txt|zip|xlsx)$/i.test(f.name)) {
      layer.alert('支持的格式：CSV / TXT / ZIP / XLSX');
      fi.value = ''; sb.disabled = true; fn.textContent = ''; pwdBox.style.display = 'none'; return;
    }
    if (f.size > 100 * 1024 * 1024) {
      layer.alert('文件过大（>100MB），请分月导出');
      fi.value = ''; sb.disabled = true; fn.textContent = ''; pwdBox.style.display = 'none'; return;
    }
    var ext = f.name.split('.').pop().toLowerCase();
    // 只有 zip 显示密码框
    pwdBox.style.display = (ext === 'zip') ? 'block' : 'none';
    fn.textContent = '✅ 已选择：' + f.name + '（' + (f.size/1024).toFixed(1) + ' KB）';
    sb.disabled = false;
  }
}

document.getElementById('uploadForm').addEventListener('submit', function(){
  if (!fi.files.length) return false;
  sb.disabled = true;
  sb.innerHTML = '<i class="fa fa-spinner fa-spin"></i> 解析中，请稍候...';
});
</script>
</body>
</html>