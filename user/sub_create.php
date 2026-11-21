<?php
$is_defend = true;
include("../includes/common.php");
if($islogin2 != 1) exit("<script>location.href='./login.php';</script>");

$uid = (int)$userrow['uid'];
$myLevel = (int)$userrow['sub_level'];
$myRate  = (float)$userrow['rate'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');
    
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $pwd      = trim($_POST['pwd'] ?? '');
    $rate     = (float)($_POST['rate'] ?? 0);
    $parentUid = (int)($_POST['parent_uid'] ?? $uid);
    
    if ($myLevel >= 3) exit(json_encode(['code'=>-1, 'msg'=>'您已达最深级别，无法创建下级']));
    if (strlen($username) < 2) exit(json_encode(['code'=>-1, 'msg'=>'账号至少 2 位']));
    if (strlen($pwd) < 6) exit(json_encode(['code'=>-1, 'msg'=>'密码至少 6 位']));
    if ($rate < 0 || $rate > 50) exit(json_encode(['code'=>-1, 'msg'=>'分润比例 0-50']));
    
    // 校验 parent_uid 是不是我的下级（仅一级可帮下级创建）
    if ($parentUid !== $uid) {
        if ($myLevel !== 1) exit(json_encode(['code'=>-1, 'msg'=>'无权操作']));
        $parent = $DB->getRow("SELECT uid, sub_level, upid FROM pay_user WHERE uid=:u", [':u'=>$parentUid]);
        if (!$parent) exit(json_encode(['code'=>-1, 'msg'=>'目标上级不存在']));
        // 必须是我的直接下级
        if ((int)$parent['upid'] !== $uid) exit(json_encode(['code'=>-1, 'msg'=>'只能帮直接下级创建']));
        if ((int)$parent['sub_level'] !== 2) exit(json_encode(['code'=>-1, 'msg'=>'该下级已达最深，无法创建']));
    }
    
    // 账号唯一检查
    if ($DB->getColumn("SELECT COUNT(*) FROM pay_user WHERE username=:u", [':u'=>$username])) {
        exit(json_encode(['code'=>-1, 'msg'=>'账号已存在']));
    }
    if ($email && $DB->getColumn("SELECT COUNT(*) FROM pay_user WHERE email=:e", [':e'=>$email])) {
        exit(json_encode(['code'=>-1, 'msg'=>'邮箱已存在']));
    }
    
    // 计算新层级
    $parentInfo = $DB->getRow("SELECT uid, sub_level FROM pay_user WHERE uid=:u", [':u'=>$parentUid]);
    $newLevel = (int)$parentInfo['sub_level'] + 1;
    if ($newLevel > 3) exit(json_encode(['code'=>-1, 'msg'=>'层级超限']));
    
    $key = random(32);
    
    $ok = $DB->exec("INSERT INTO pay_user (upid, gid, `key`, money, email, phone, username, sub_level, rate, addtime, pay, settle, keylogin, apply, status) 
                     VALUES (:upid, 4, :key, 0.00, :email, :phone, :username, :lv, :rate, NOW(), 1, 1, 1, 1, 1)",
        [':upid'=>$parentUid, ':key'=>$key, ':email'=>$email, ':phone'=>$phone, ':username'=>$username, ':lv'=>$newLevel, ':rate'=>$rate]);
    
    if (!$ok) exit(json_encode(['code'=>-1, 'msg'=>'创建失败']));
    $newUid = (int)$DB->lastInsertId();
    
    // 设置密码
    $pwdHash = getMd5Pwd($pwd, $newUid);
    $DB->exec("UPDATE pay_user SET pwd=:p WHERE uid=:u", [':p'=>$pwdHash, ':u'=>$newUid]);
    
    exit(json_encode([
        'code'=>1, 
        'msg'=>"创建成功！\nUID：{$newUid}\n账号：{$username}\n密码：{$pwd}\n层级：L{$newLevel}\n分润：{$rate}%",
        'uid'=>$newUid
    ]));
}

// GET：渲染页面
// 可选：帮某个下级创建（?for=child 显示下拉选 parent）
$canHelpChild = ($myLevel === 1);
$myDirectSubs = [];
if ($canHelpChild) {
    $myDirectSubs = $DB->getAll("SELECT uid, username, email, sub_level FROM pay_user WHERE upid=:u AND sub_level=2 ORDER BY uid", [':u'=>$uid]);
}

$title = '创建下级商户';
include './head.php';
?>
<style>
.crt-card{background:#fff;border-radius:14px;padding:28px;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:20px;max-width:680px;margin-left:auto;margin-right:auto;}
.fm-row{margin-bottom:18px;}
.fm-row label{display:block;font-size:13px;color:#333;font-weight:600;margin-bottom:6px;}
.fm-row input,.fm-row select{width:100%;padding:11px 14px;border:1px solid #d9e2ec;border-radius:8px;font-size:14px;box-sizing:border-box;}
.fm-row .hint{font-size:12px;color:#888;margin-top:4px;}
.btn-crt{background:linear-gradient(135deg,#07c160,#059948);color:#fff;border:none;padding:14px 40px;border-radius:12px;font-size:16px;font-weight:700;cursor:pointer;width:100%;}
.btn-crt:disabled{opacity:.6;cursor:not-allowed;}
.tip{background:#f0f7ff;border-left:3px solid #1677ff;padding:12px 16px;border-radius:6px;margin-bottom:16px;font-size:13px;color:#333;line-height:1.8;}
</style>

<div id="content" class="app-content" role="main">
<div class="app-content-body">
<div class="bg-light lter b-b wrapper-md">
  <h1 class="m-n font-thin h3"><i class="fa fa-user-plus"></i> 创建下级商户</h1>
</div>
<div class="wrapper-md">

  <div class="crt-card">
    <div class="tip">
      · 您当前是 <b>L<?php echo $myLevel;?></b>，创建后下级为 <b>L<?php echo $myLevel+1;?></b><br>
      · 分润比例：下级每笔收款，按比例分给您（从下级余额扣）<br>
      · 下级创建后立即可用，无需审核
    </div>

    <form id="crtForm" onsubmit="return false;">
      <?php if ($canHelpChild && count($myDirectSubs) > 0): ?>
      <div class="fm-row">
        <label>归属</label>
        <select id="parent_uid">
          <option value="<?php echo $uid;?>">归我（我的一级下级）</option>
          <?php foreach ($myDirectSubs as $s): ?>
          <option value="<?php echo $s['uid'];?>">帮下级 [<?php echo $s['uid'];?> <?php echo htmlspecialchars($s['username']);?>] 创建三级</option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php else: ?>
      <input type="hidden" id="parent_uid" value="<?php echo $uid;?>">
      <?php endif; ?>

      <div class="fm-row">
        <label>登录账号 <span style="color:#e74c3c;">*</span></label>
        <input type="text" id="username" placeholder="如：dianpu001" maxlength="32">
      </div>

      <div class="fm-row">
        <label>登录密码 <span style="color:#e74c3c;">*</span></label>
        <input type="text" id="pwd" placeholder="至少 6 位，创建后请告知下级" maxlength="32">
      </div>

      <div class="fm-row">
        <label>邮箱（可选）</label>
        <input type="email" id="email" placeholder="用于找回密码和邮件推送" maxlength="64">
      </div>

      <div class="fm-row">
        <label>手机号（可选）</label>
        <input type="text" id="phone" placeholder="11 位手机号" maxlength="20">
      </div>

      <div class="fm-row">
        <label>分润比例（%） <span style="color:#e74c3c;">*</span></label>
        <input type="number" id="rate" value="0" min="0" max="50" step="0.01">
        <div class="hint">下级每笔订单，按此比例分给您。0 表示不分成</div>
      </div>

      <button class="btn-crt" id="btnCrt" onclick="doCreate()">✅ 创建下级商户</button>
    </form>
  </div>

</div>
</div>
</div>

<script>
function doCreate() {
  var btn = document.getElementById('btnCrt');
  var data = {
    parent_uid: document.getElementById('parent_uid').value,
    username:   document.getElementById('username').value.trim(),
    pwd:        document.getElementById('pwd').value.trim(),
    email:      document.getElementById('email').value.trim(),
    phone:      document.getElementById('phone').value.trim(),
    rate:       document.getElementById('rate').value
  };
  if (!data.username || data.username.length < 2) { alert('账号至少 2 位'); return; }
  if (!data.pwd || data.pwd.length < 6) { alert('密码至少 6 位'); return; }

  btn.disabled = true; btn.textContent = '⏳ 创建中...';
  var fd = new FormData();
  for (var k in data) fd.append(k, data[k]);
  fetch('./sub_create.php', {method:'POST', body:fd})
    .then(r => r.json())
    .then(d => {
      if (d.code === 1) {
        // 构建带复制按钮的弹窗内容
        var copyHtml = '<div style="padding:10px 0;">'
            + '<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:15px; font-size:14px; line-height:2; white-space:pre-wrap; margin-bottom:15px; color:#334155;" id="copyTextArea">'
            + d.copy_text
            + '</div>'
            + '<button type="button" onclick="copyLoginInfo()" style="width:100%; padding:10px; background:#3b82f6; color:#fff; border:none; border-radius:6px; font-size:15px; font-weight:bold; cursor:pointer; transition: background 0.2s;" onmouseover="this.style.background=\'#2563eb\'" onmouseout="this.style.background=\'#3b82f6\'">📋 一键复制登录信息</button>'
            + '</div>';

        if (typeof layer !== 'undefined') {
            layer.open({
                type: 1,
                title: '✅ 创建成功',
                area: ['90%', 'auto'],
                maxWidth: 400,
                content: copyHtml,
                btn: ['前往列表'],
                yes: function(index){
                    layer.close(index);
                    location.href = './sub_list.php';
                }
            });
            
            // 定义全局复制函数供按钮调用
            window.copyLoginInfo = function() {
                var text = d.copy_text;
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(function() {
                        layer.msg('✅ 复制成功！可以去粘贴给下级了', {icon:1});
                    }).catch(function(err) {
                        fallbackCopyText(text);
                    });
                } else {
                    fallbackCopyText(text);
                }
            };
            
            function fallbackCopyText(text) {
                var textarea = document.createElement("textarea");
                textarea.value = text;
                textarea.style.position = "fixed";
                textarea.style.opacity = "0";
                document.body.appendChild(textarea);
                textarea.select();
                try {
                    document.execCommand('copy');
                    layer.msg('✅ 复制成功！可以去粘贴给下级了', {icon:1});
                } catch (err) {
                    layer.alert('复制失败，请手动长按选中文字复制！');
                }
                document.body.removeChild(textarea);
            }
        } else {
            // 如果没引入 layer 库的备选方案
            var input = document.createElement('textarea');
            input.value = d.copy_text;
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            document.body.removeChild(input);
            alert('✅ 登录信息已复制到剪贴板！点击确定前往列表。');
            location.href = './sub_list.php';
        }
      } else {
        alert('失败：' + d.msg);
        btn.disabled = false; btn.textContent = '✅ 创建下级商户';
      }
    })
    .catch(e => {
      alert('网络错误：' + e.message);
      btn.disabled = false; btn.textContent = '✅ 创建下级商户';
    });
}
</script>
<?php include './foot.php'; ?>