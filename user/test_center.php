<?php
include("../includes/common.php");
if($islogin2==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
$uid = (int)$userrow['uid'];
$title = '功能测试中心';
$my = $_GET['my'] ?? '';

// ============ AJAX 接口 ============
if ($my !== '') {
    header('Content-Type: application/json; charset=utf-8');
    $act = $my;

    // 1. 邮件测试
    if ($act === 'test_mail') {
        $to = trim($_POST['to'] ?? '');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) exit(json_encode(['code'=>-1,'msg'=>'收件邮箱格式错误']));
        $cfg = $DB->getRow("SELECT mail_smtp_host, mail_smtp_port, mail_smtp_user, mail_smtp_pwd, mail_smtp_secure, mail_from_name FROM pay_user_botconfig WHERE uid=?", [$uid]);
        if (!$cfg || empty($cfg['mail_smtp_host']) || empty($cfg['mail_smtp_user'])) exit(json_encode(['code'=>-1,'msg'=>'请先到「邮件推送」配置 SMTP']));
        require_once __DIR__ . '/../includes/lib/MailOrder.php';
        $testOrder = [
            'trade_no' => 'TEST' . date('YmdHis') . rand(1000,9999),
            'uid'      => $uid,
            'name'     => '功能测试订单',
            'money'    => '1.00',
            'realmoney'=> '1.00',
        ];
        try {
            $r = \lib\MailOrder::push($testOrder, $to);
            exit(json_encode(['code'=>$r ? 0 : -1, 'msg'=>$r ? "✅ 测试邮件已发送到 $to（请查收）" : "❌ 发送失败，看 hook.log 或 SMTP 配置"]));
        } catch (Throwable $e) {
            exit(json_encode(['code'=>-1, 'msg'=>'❌ 异常：' . $e->getMessage()]));
        }
    }

    // 2. TG 测试
    if ($act === 'test_tg') {
        $token = trim($_POST['token'] ?? '');
        $chat  = trim($_POST['chat'] ?? '');
        if (!$token || !$chat) exit(json_encode(['code'=>-1,'msg'=>'Token 和 Chat ID 不能为空']));
        $url = "https://api.telegram.org/bot{$token}/sendMessage";
        $post = http_build_query([
            'chat_id' => $chat,
            'text' => "🔔 <b>heimaopay · 功能测试</b>\n━━━━━━━━━━━━━━━━━━\n📦 商品：功能测试订单\n💰 金额：<b>￥1.00</b>\n🔑 订单：TEST" . date('His') . "\n🕐 时间：" . date('Y-m-d H:i:s') . "\n━━━━━━━━━━━━━━━━━━\n💡 如果你看到这条消息，说明配置成功！",
            'parse_mode' => 'HTML',
        ]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$post, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>10, CURLOPT_SSL_VERIFYPEER=>false]);
        $resp = curl_exec($ch); curl_close($ch);
        $j = json_decode($resp, true);
        if (($j['ok'] ?? false) === true) exit(json_encode(['code'=>0, 'msg'=>'✅ 测试消息已发送，请查看 TG']));
        exit(json_encode(['code'=>-1, 'msg'=>'❌ 发送失败：' . ($j['description'] ?? '未知错误')]));
    }

    // 3. 下级推送模拟（把一笔虚拟订单推给指定下级）
    if ($act === 'test_sub_push') {
        $subUid = (int)($_POST['sub_uid'] ?? 0);
        if ($subUid <= 0) exit(json_encode(['code'=>-1, 'msg'=>'请选下级']));
        $sp = $DB->getRow("SELECT uid, username, sub_push_email, sub_push_status, sub_push_tg FROM pay_user WHERE uid=?", [$subUid]);
        if (!$sp) exit(json_encode(['code'=>-1, 'msg'=>'下级不存在']));
        if ((int)$sp['sub_push_status'] !== 1) exit(json_encode(['code'=>-1, 'msg'=>'下级推送资料未通过审批']));
        $to = $sp['sub_push_email'] ?: '';
        if (!$to) exit(json_encode(['code'=>-1, 'msg'=>'下级没配收件邮箱，只能测 TG 或先让下级填邮箱']));
        // 用当前 uid 的 SMTP 发（模拟上级帮下级代发）
        $testOrder = [
            'trade_no' => 'SUBTEST' . date('YmdHis') . rand(100,999),
            'uid'      => $uid,
            'name'     => '下级推送测试',
            'money'    => '1.00',
            'realmoney'=> '1.00',
        ];
        try {
            require_once __DIR__ . '/../includes/lib/MailOrder.php';
            $r = \lib\MailOrder::push($testOrder, $to);
            exit(json_encode(['code'=>$r ? 0 : -1, 'msg'=>$r ? "✅ 测试推送已发给下级 #{$subUid} 邮箱 $to" : "❌ 推送失败"]));
        } catch (Throwable $e) {
            exit(json_encode(['code'=>-1, 'msg'=>'❌ 异常：' . $e->getMessage()]));
        }
    }

    // 4. 收款码测试（模拟选码）
    if ($act === 'test_qrcode') {
        $money = (float)($_POST['money'] ?? 100);
        $type  = (int)($_POST['type'] ?? 1);
        $ip    = trim($_POST['ip'] ?? '');
        if ($ip === '') $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        try {
            require_once __DIR__ . '/../plugins/mapay/_region_helper.php';
            require_once __DIR__ . '/../plugins/mapay/mapay_plugin.php';
            // 直接模拟
            $fakeOrder = [
                'uid' => $uid,
                'money' => $money,
                'realmoney' => $money,
                'type' => $type,
            ];
            $GLOBALS['order'] = $fakeOrder;
            // 用反射调 pickWithRouteOrChildren
            $ref = new ReflectionClass('mapay_plugin');
            $m = $ref->getMethod('pickWithRouteOrChildren');
            $m->setAccessible(true);
            $qr = $m->invoke(null, $DB, $uid, null, $money);
            if (!$qr) exit(json_encode(['code'=>-1, 'msg'=>'未匹配到任何可用收款码']));
            exit(json_encode([
                'code'=>0,
                'msg'=>"✅ 匹配成功",
                'data'=>[
                    'id' => $qr['id'],
                    'uid' => $qr['uid'],
                    'channel' => $qr['channel'],
                    'remark' => $qr['remark'] ?? '',
                    'region' => $qr['region_province'] ?? '',
                    'bind_province' => $qr['bind_province'] ?? '',
                    'bind_ip' => $qr['bind_ip'] ?? '',
                    'weight' => $qr['weight'] ?? 100,
                    'qrcode_img' => $qr['qrcode_img'] ?? '',
                    'qrcode_content' => mb_substr($qr['qrcode_content'] ?? '', 0, 60) . '...',
                ]
            ]));
        } catch (Throwable $e) {
            exit(json_encode(['code'=>-1, 'msg'=>'❌ 异常：' . $e->getMessage()]));
        }
    }

    // 5. IP 归属地测试
    if ($act === 'test_ip') {
        $ip = trim($_POST['ip'] ?? '');
        if (!filter_var($ip, FILTER_VALIDATE_IP)) exit(json_encode(['code'=>-1, 'msg'=>'IP 格式错误']));
        try {
            require_once __DIR__ . '/../route/lib/IpLocation.php';
            if (!defined('__IPLOC_INITED')) { IpLocation::init(); define('__IPLOC_INITED', 1); }
            $r = IpLocation::lookup($ip);
            exit(json_encode([
                'code'=>0,
                'ip'=>$ip,
                'province'=>preg_replace('/[省市区]$/u', '', $r['province'] ?? ''),
                'city'=>$r['city'] ?? '',
                'isp'=>$r['isp'] ?? '',
            ]));
        } catch (Throwable $e) {
            exit(json_encode(['code'=>-1, 'msg'=>$e->getMessage()]));
        }
    }

    // 6. 回调 notify_url 测试
    if ($act === 'test_callback') {
        $url = trim($_POST['url'] ?? '');
        if (!preg_match('#^https?://#i', $url)) exit(json_encode(['code'=>-1, 'msg'=>'URL 格式错误']));
        $testData = http_build_query([
            'trade_no' => 'CB' . date('YmdHis'),
            'out_trade_no' => 'TEST' . time(),
            'money' => '1.00',
            'status' => '1',
            'sign' => 'test_sign',
            'test' => '1',
        ]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $testData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($err) exit(json_encode(['code'=>-1, 'msg'=>'❌ 连接失败：' . $err]));
        exit(json_encode(['code'=>0, 'msg'=>"✅ 已发送 POST，HTTP $code，返回：" . mb_substr($resp ?: '(空)', 0, 200)]));
    }

    exit(json_encode(['code'=>-1, 'msg'=>'未知操作']));
}

// ============ 页面数据 ============
$mailCfg = $DB->getRow("SELECT * FROM pay_user_botconfig WHERE uid=?", [$uid]);
$smtpReady = !empty($mailCfg['mail_smtp_host']) && !empty($mailCfg['mail_smtp_user']);
$subs = $DB->getAll("SELECT uid, username, sub_push_email, sub_push_status FROM pay_user WHERE upid=? ORDER BY uid ASC", [$uid]);
$myQrs = $DB->getAll("SELECT id, uid, channel, remark, status FROM pay_qrcode WHERE uid=? ORDER BY id DESC LIMIT 30", [$uid]);

include './head.php';
?>
<style>
.tc-hero{background:linear-gradient(135deg,#0d47a1,#1677ff);color:#fff;border-radius:14px;padding:28px;margin-bottom:22px;box-shadow:0 6px 24px rgba(13,71,161,.18);}
.tc-hero h2{margin:0 0 8px;font-size:22px;font-weight:800;}
.tc-hero p{margin:0;opacity:.9;font-size:14px;line-height:1.7;}
.tc-card{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:20px;}
.tc-card h3{margin:0 0 14px;font-size:16px;font-weight:800;color:#0f172a;padding-left:12px;border-left:4px solid #1677ff;}
.tc-status{display:inline-block;padding:3px 10px;border-radius:10px;font-size:12px;font-weight:700;margin-left:8px;}
.st-ok{background:#dcfce7;color:#15803d;}
.st-warn{background:#fef3c7;color:#a16207;}
.st-no{background:#fee2e2;color:#b91c1c;}
.tc-form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;}
.tc-form-row.full{grid-template-columns:1fr;}
.tc-form-row label{font-size:12px;color:#666;display:block;margin-bottom:4px;}
.tc-form-row input,.tc-form-row select,.tc-form-row textarea{width:100%;padding:9px 12px;border:1px solid #d9e2ec;border-radius:8px;font-size:13px;}
.tc-btn{padding:9px 22px;border-radius:8px;border:none;font-size:13px;font-weight:700;cursor:pointer;color:#fff;background:#1677ff;}
.tc-btn:hover{opacity:.9;}
.tc-btn.green{background:#07c160;}
.tc-btn.orange{background:#f59e0b;}
.tc-btn.purple{background:#8b5cf6;}
.tc-btn.red{background:#e74c3c;}
.tc-result{margin-top:12px;padding:12px 14px;border-radius:8px;font-size:13px;line-height:1.7;display:none;}
.tc-result.ok{background:#f0fdf4;color:#166534;border-left:3px solid #16a34a;display:block;}
.tc-result.err{background:#fef2f2;color:#991b1b;border-left:3px solid #dc2626;display:block;}
.tc-result.info{background:#eff6ff;color:#1e40af;border-left:3px solid #2563eb;display:block;}
.tc-hint{font-size:12px;color:#94a3b8;margin-top:6px;}
</style>
<div id="content" class="app-content" role="main">
<div class="app-content-body">

<div class="bg-light lter b-b wrapper-md">
  <h1 class="m-n font-thin h3"><i class="fa fa-flask"></i> 功能测试中心</h1>
</div>

<div class="wrapper-md">

<div class="tc-hero">
  <h2>🧪 上线前先测一遍</h2>
  <p>这里有所有功能的测试入口。改完配置或搭建完成后，每一项都点一遍，全部通过再放心上线。</p>
</div>

<!-- 1. 邮件测试 -->
<div class="tc-card">
  <h3>📧 邮件推送测试 <span class="tc-status <?= $smtpReady?'st-ok':'st-no' ?>"><?= $smtpReady?'已配置 SMTP':'未配置 SMTP' ?></span></h3>
  <?php if (!$smtpReady): ?>
    <div class="tc-result err">请先到 <a href="./mail_push.php">邮件推送</a> 配置 SMTP 服务器、发件邮箱、授权码</div>
  <?php else: ?>
    <div class="tc-form-row full">
      <div>
        <label>收件邮箱（测试邮件发到这里）</label>
        <input id="mail_to" placeholder="如 your@gmail.com" value="<?= htmlspecialchars($userrow['email'] ?? '') ?>">
      </div>
    </div>
    <button class="tc-btn" onclick="testMail()">📨 发送测试邮件</button>
    <div class="tc-hint">发件人会用你配置的 SMTP 邮箱；收件人填任意邮箱（建议填自己另一个邮箱）</div>
    <div id="r_mail" class="tc-result"></div>
  <?php endif; ?>
</div>

<!-- 2. TG 机器人测试 -->
<div class="tc-card">
  <h3>💬 Telegram 机器人测试</h3>
  <div class="tc-form-row">
    <div>
      <label>Bot Token</label>
      <input id="tg_token" placeholder="8625xxxx:AAFL..." value="<?= htmlspecialchars($mailCfg['own_bot_token'] ?? '') ?>">
    </div>
    <div>
      <label>Chat ID（或 -100 开头的群 ID）</label>
      <input id="tg_chat" placeholder="例如 7811967320" value="<?= htmlspecialchars($mailCfg['own_bot_chatid'] ?? '') ?>">
    </div>
  </div>
  <button class="tc-btn green" onclick="testTg()">📤 发送测试消息</button>
  <div class="tc-hint">向 <a href="https://t.me/userinfobot" target="_blank">@userinfobot</a> 发消息可获取你的 Chat ID</div>
  <div id="r_tg" class="tc-result"></div>
</div>

<!-- 3. 下级推送测试 -->
<div class="tc-card">
  <h3>👥 下级推送测试 <span class="tc-status <?= $subs?'st-ok':'st-warn' ?>"><?= count($subs).' 个下级' ?></span></h3>
  <?php if (!$subs): ?>
    <div class="tc-result info">暂无下级商户。先去 <a href="./sub_create.php">创建下级</a></div>
  <?php else: ?>
    <div class="tc-form-row">
      <div>
        <label>选择下级</label>
        <select id="sub_uid">
          <?php foreach ($subs as $s): ?>
            <option value="<?= $s['uid'] ?>">#<?= $s['uid'] ?> · <?= htmlspecialchars($s['username'] ?: '—') ?> · <?= $s['sub_push_email'] ?: '未配邮箱' ?> · <?= (int)$s['sub_push_status']===1?'已通过':'待审批' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button class="tc-btn orange" onclick="testSubPush()">📨 向下级发测试推送</button>
    <div class="tc-hint">用你的 SMTP 给下级配置的收件邮箱发一封测试邮件</div>
    <div id="r_sub" class="tc-result"></div>
  <?php endif; ?>
</div>

<!-- 4. 收款码选择测试 -->
<div class="tc-card">
  <h3>💳 收款码选择测试</h3>
  <div class="tc-form-row">
    <div>
      <label>模拟订单金额（元）</label>
      <input id="qr_money" type="number" value="100" step="0.01">
    </div>
    <div>
      <label>支付方式</label>
      <select id="qr_type">
        <option value="1">支付宝</option>
        <option value="2">微信</option>
        <option value="4">银行卡</option>
      </select>
    </div>
  </div>
  <div class="tc-form-row full">
    <div>
      <label>模拟客户 IP（留空用你的真实 IP）</label>
      <input id="qr_ip" placeholder="如 113.108.182.1（广东）">
    </div>
  </div>
  <button class="tc-btn purple" onclick="testQrcode()">🔍 跑一遍选码逻辑</button>
  <div class="tc-hint">系统会按现在的路由规则/权重/金额/日限额，模拟选出一张码</div>
  <div id="r_qr" class="tc-result"></div>
</div>

<!-- 5. IP 归属地测试 -->
<div class="tc-card">
  <h3>📍 IP 归属地测试</h3>
  <div class="tc-form-row">
    <div>
      <label>IP 地址</label>
      <input id="ip_q" placeholder="如 223.5.5.5">
    </div>
  </div>
  <button class="tc-btn" onclick="testIp()">查归属地</button>
  <div id="r_ip" class="tc-result"></div>
</div>

<!-- 6. 回调 URL 测试 -->
<div class="tc-card">
  <h3>🔗 回调 notify_url 测试</h3>
  <div class="tc-form-row full">
    <div>
      <label>你的回调 URL</label>
      <input id="cb_url" placeholder="https://your-site.com/notify.php">
    </div>
  </div>
  <button class="tc-btn" onclick="testCallback()">📡 发一笔测试回调</button>
  <div class="tc-hint">向该 URL 发一个 POST 请求（模拟支付成功回调），看对方是否正常接收</div>
  <div id="r_cb" class="tc-result"></div>
</div>

</div>
</div>
</div>

<script>
function show(id, ok, msg, cls) {
  var el = document.getElementById(id);
  el.className = 'tc-result ' + (ok ? (cls || 'ok') : 'err');
  el.innerHTML = msg;
}
function post(url, data) {
  var fd = new FormData();
  for (var k in data) fd.append(k, data[k]);
  return fetch(url, {method:'POST', body:fd}).then(r=>r.json());
}

function testMail() {
  var to = document.getElementById('mail_to').value.trim();
  if (!to) return alert('请填收件邮箱');
  show('r_mail', true, '⏳ 发送中...', 'info');
  post('?my=test_mail', {to:to}).then(d=>show('r_mail', d.code===0, d.msg));
}
function testTg() {
  var token = document.getElementById('tg_token').value.trim();
  var chat = document.getElementById('tg_chat').value.trim();
  if (!token || !chat) return alert('请填 Token 和 Chat ID');
  show('r_tg', true, '⏳ 发送中...', 'info');
  post('?my=test_tg', {token:token, chat:chat}).then(d=>show('r_tg', d.code===0, d.msg));
}
function testSubPush() {
  var sub = document.getElementById('sub_uid').value;
  show('r_sub', true, '⏳ 发送中...', 'info');
  post('?my=test_sub_push', {sub_uid:sub}).then(d=>show('r_sub', d.code===0, d.msg));
}
function testQrcode() {
  var money = document.getElementById('qr_money').value;
  var type = document.getElementById('qr_type').value;
  var ip = document.getElementById('qr_ip').value.trim();
  show('r_qr', true, '⏳ 匹配中...', 'info');
  post('?my=test_qrcode', {money:money, type:type, ip:ip}).then(d=>{
    if (d.code !== 0) return show('r_qr', false, d.msg);
    var q = d.data;
    var html = '<b>✅ 匹配成功</b><br>' +
      '<b>码 ID：</b>#' + q.id + '<br>' +
      '<b>Owner：</b>' + q.uid + '<br>' +
      '<b>渠道：</b>' + q.channel + '<br>' +
      '<b>备注：</b>' + (q.remark || '—') + '<br>' +
      '<b>归属省：</b>' + (q.region || '未填') + '<br>' +
      '<b>绑定省：</b>' + (q.bind_province || '未填') + '<br>' +
      '<b>绑定 IP：</b>' + (q.bind_ip || '未填') + '<br>' +
      '<b>权重：</b>' + q.weight;
    show('r_qr', true, html);
  });
}
function testIp() {
  var ip = document.getElementById('ip_q').value.trim();
  if (!ip) return alert('请填 IP');
  show('r_ip', true, '⏳ 查询中...', 'info');
  post('?my=test_ip', {ip:ip}).then(d=>{
    if (d.code !== 0) return show('r_ip', false, d.msg);
    show('r_ip', true, '<b>IP：</b>' + d.ip + '<br><b>省份：</b>' + (d.province || '未识别') + '<br><b>城市：</b>' + (d.city || '未识别') + '<br><b>运营商：</b>' + (d.isp || '未识别'));
  });
}
function testCallback() {
  var url = document.getElementById('cb_url').value.trim();
  if (!url) return alert('请填回调 URL');
  show('r_cb', true, '⏳ 发送中...', 'info');
  post('?my=test_callback', {url:url}).then(d=>show('r_cb', d.code===0, d.msg));
}
</script>
<?php include './foot.php'; ?>