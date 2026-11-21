<?php
$is_defend = true;
include("../includes/common.php");
if($islogin2==1){}else exit("<script>location.href='./login.php';</script>");

$uid = (int)$userrow['uid'];

// 服务期状态
$status     = \lib\Service::getStatus($uid);
$expire     = \lib\Service::getExpire($uid);
$quota      = \lib\Service::getApkQuota($uid);
$used       = \lib\Service::getApkUsed($uid);
$remain     = max(0, $quota - $used);
$cert       = (int)$userrow['cert'];
$canClaim   = $cert && ($status === 'active' || $status === 'trial') && $remain > 0;

// 我的激活码
$licenses = $DB->getAll("SELECT * FROM pay_license WHERE uid=:u ORDER BY id DESC LIMIT 50", [':u'=>$uid]);

$title = '我的激活码';
include './head.php';
?>
<style>
.lic-card{background:#fff;border-radius:14px;padding:24px;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:20px;}
.lic-badge{display:inline-block;padding:6px 14px;border-radius:20px;font-size:13px;font-weight:700;}
.bd-green{background:#d9f7be;color:#389e0d;}
.bd-yellow{background:#fff7e6;color:#d46b08;}
.bd-red{background:#fff1f0;color:#cf1322;}
.bd-gray{background:#f5f5f5;color:#8c8c8c;}
.lic-row{display:flex;gap:16px;flex-wrap:wrap;margin-top:16px;}
.lic-num{flex:1;min-width:150px;padding:16px;border:1px solid #e5eaf3;border-radius:10px;text-align:center;}
.lic-num .n{font-size:26px;font-weight:800;color:#1677ff;}
.lic-num .l{font-size:12px;color:#888;margin-top:4px;}
.btn-claim{background:linear-gradient(135deg,#07c160,#05a050);color:#fff;border:none;padding:14px 40px;border-radius:12px;font-size:16px;font-weight:700;cursor:pointer;}
.btn-claim:disabled{opacity:.5;cursor:not-allowed;}
.btn-apk{background:#1677ff;color:#fff;border:none;padding:14px 28px;border-radius:12px;font-size:15px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:8px;margin-left:10px;}
.btn-apk:hover{background:#0e4fb8;color:#fff;text-decoration:none;}
.lic-item{border:1px solid #e5eaf3;border-radius:10px;padding:14px;margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;gap:12px;}
.lic-code{font-family:Consolas,Monaco,monospace;font-size:15px;font-weight:700;color:#1677ff;letter-spacing:1px;}
.tip{background:#f0f7ff;border-left:3px solid #1677ff;padding:12px 16px;border-radius:6px;margin-top:16px;font-size:13px;color:#333;line-height:1.7;}
.tip.err{background:#fff1f0;border-left-color:#e74c3c;}
.tip.warn{background:#fff8e6;border-left-color:#f59e0b;}
</style>

<div id="content" class="app-content" role="main">
<div class="app-content-body">

<div class="bg-light lter b-b wrapper-md">
  <h1 class="m-n font-thin h3"><i class="fa fa-key"></i> 我的激活码</h1>
</div>

<div class="wrapper-md">

  <?php if($cert == 0): ?>
  <div class="lic-card tip err">
    ⚠️ 您还没有完成实名认证，请先 <a href="/user/cert.php">前往认证</a>，认证通过后才能领取激活码。
  </div>
  <?php endif; ?>

  <?php if($cert && !$canClaim && $remain <= 0): ?>
  <div class="lic-card tip warn">
    ⚠️ 您的 APK 设备额度已用满（<?php echo $used;?>/<?php echo $quota;?>）。需要更多设备请前往
    <a href="/user/service.php">系统服务</a> 增加额度。
  </div>
  <?php endif; ?>

  <?php if($cert && !$canClaim && !($remain <= 0) && ($status === 'expired' || $status === 'trial_expired' || $status === 'none')): ?>
  <div class="lic-card tip err">
    ⚠️ 您的系统服务已到期，请先前往 <a href="/user/service.php">系统服务</a> 续费。
  </div>
  <?php endif; ?>

  <div class="lic-card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
      <div>
        <div style="font-size:14px;color:#888;margin-bottom:8px;">服务状态</div>
        <?php
        $map = [
          'active'        => ['bd-green','使用中'],
          'trial'         => ['bd-yellow','试用中'],
          'expired'       => ['bd-red','已到期'],
          'trial_expired' => ['bd-red','试用已结束'],
          'none'          => ['bd-gray','未开通'],
        ];
        $s = $map[$status] ?? ['bd-gray','未知'];
        ?>
        <span class="lic-badge <?php echo $s[0]; ?>"><?php echo $s[1]; ?></span>
      </div>
      <div style="text-align:right;">
        <div style="font-size:14px;color:#888;">到期时间</div>
        <div style="font-size:18px;font-weight:700;color:#333;"><?php echo $expire ?: '—'; ?></div>
      </div>
    </div>

    <div class="lic-row">
      <div class="lic-num"><div class="n"><?php echo $used; ?> / <?php echo $quota; ?></div><div class="l">已用 / 总额度</div></div>
      <div class="lic-num"><div class="n"><?php echo $remain; ?></div><div class="l">剩余可领取</div></div>
    </div>

    <div style="margin-top:24px;text-align:center;">
      <button class="btn-claim" id="btnClaim" <?php echo $canClaim ? '' : 'disabled'; ?> onclick="claim()">🎁 领取一个激活码</button>
      <a href="/xinda_listener.apk" class="btn-apk">📱 下载 APK</a>
    </div>

    <div class="tip">
      · 每领取一个激活码，绑定 1 台设备（一码一设备，禁止换绑）<br>
      · APK 输入激活码 + 密钥后自动激活，激活后随系统服务期走<br>
      · 服务到期 → APK 立即停用；续费后自动恢复<br>
      · 如需更多设备，请前往 <a href="/user/service.php">系统服务</a> 扩容
    </div>
  </div>

  <div class="lic-card">
    <h4 style="margin-top:0;color:#333;"><i class="fa fa-list"></i> 我的激活码列表（<?php echo count($licenses); ?>）</h4>

    <?php if(!$licenses): ?>
      <div style="text-align:center;color:#888;padding:30px;">暂无激活码，请点击上方按钮领取</div>
    <?php else: foreach($licenses as $l):
      $exp = $l['expire_time'] ? strtotime($l['expire_time']) : 0;
      $now = time();
      $st_class = 'bd-gray'; $st_text = '未知';
      if ($l['status'] == 2)      { $st_class='bd-red';    $st_text='已禁用'; }
      elseif ($exp > 0 && $exp < $now) { $st_class='bd-red';    $st_text='已过期'; }
      elseif (!empty($l['device_id'])) { $st_class='bd-green';  $st_text='已激活'; }
      elseif (!empty($l['code']))      { $st_class='bd-yellow'; $st_text='待激活'; }
    ?>
    <div class="lic-item">
      <div style="min-width:0;flex:1;">
        <div class="lic-code"><?php echo htmlspecialchars($l['code']); ?></div>
        <?php if(!empty($l['secret'])): ?>
        <div style="color:#888;font-size:12px;margin-top:4px;">
          密钥：<code style="color:#1677ff;user-select:all;"><?php echo htmlspecialchars($l['secret']); ?></code>
        </div>
        <?php endif; ?>
        <div style="color:#888;font-size:12px;margin-top:4px;">
          <?php if($l['activate_time']): ?>激活：<?php echo $l['activate_time'];?> · <?php endif; ?>
          <?php if($l['device_id']): ?>设备：<?php echo htmlspecialchars(substr($l['device_id'],0,16));?>...<?php endif; ?>
          <?php if(!$l['activate_time'] && !$l['device_id']): ?>创建：<?php echo $l['addtime'];?><?php endif; ?>
        </div>
      </div>
      <span class="lic-badge <?php echo $st_class; ?>"><?php echo $st_text; ?></span>
    </div>
    <?php endforeach; endif; ?>
  </div>

</div>
</div>
</div>

<script>
function claim(){
  var btn = document.getElementById('btnClaim');
  if (btn){ btn.disabled = true; btn.textContent = '⏳ 领取中...'; }
  var fd = new FormData();
  fd.append('act', 'claim');
  fetch('./ajax_apk.php', { method:'POST', body: fd })
    .then(function(r){ return r.json(); })
    .then(function(d){
      if (d.code === 1){
        alert('领取成功！\n激活码：' + d.data.code + '\n密钥：' + d.data.secret + '\n\n请到 APK 里输入激活。');
        location.reload();
      } else {
        alert('领取失败：' + d.msg);
        if (btn){ btn.disabled = false; btn.textContent = '🎁 领取一个激活码'; }
      }
    })
    .catch(function(e){ alert('网络错误：' + e.message); if(btn){btn.disabled=false;btn.textContent='🎁 领取一个激活码';} });
}
</script>

<?php include './foot.php'; ?>