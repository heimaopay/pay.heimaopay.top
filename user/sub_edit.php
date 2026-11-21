<?php
$is_defend = true;
include("../includes/common.php");
if($islogin2 != 1) exit("<script>location.href='./login.php';</script>");

$uid = (int)$userrow['uid'];
$myLevel = (int)$userrow['sub_level'];

$targetUid = (int)($_GET['uid'] ?? $_POST['uid'] ?? 0);
if ($targetUid <= 0) exit("<script>alert('参数错误');location.href='./sub_list.php';</script>");

// 校验目标是我下级的链上成员（最多 2 层下）
function isMyDescendant($DB, $myUid, $targetUid, $maxDepth = 2) {
    $cur = $targetUid;
    for ($i = 0; $i < $maxDepth; $i++) {
        $upid = (int)$DB->getColumn("SELECT upid FROM pay_user WHERE uid=:u", [':u'=>$cur]);
        if ($upid === $myUid) return true;
        if ($upid === 0) return false;
        $cur = $upid;
    }
    return false;
}
if (!isMyDescendant($DB, $uid, $targetUid)) {
    exit("<script>alert('无权操作该商户');location.href='./sub_list.php';</script>");
}

$target = $DB->getRow("SELECT * FROM pay_user WHERE uid=:u", [':u'=>$targetUid]);
if (!$target) exit("<script>alert('商户不存在');location.href='./sub_list.php';</script>");

// ───── 提交操作 ─────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');
    $act = $_POST['act'] ?? '';
    
    if ($act === 'save') {
        $rate = (float)($_POST['rate'] ?? 0);
        $pay  = (int)($_POST['pay'] ?? 1) === 1 ? 1 : 0;
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($rate < 0 || $rate > 50) exit(json_encode(['code'=>-1, 'msg'=>'分润 0-50']));
        
        $DB->exec("UPDATE pay_user SET rate=:r, pay=:p, email=:e, phone=:ph WHERE uid=:u",
            [':r'=>$rate, ':p'=>$pay, ':e'=>$email, ':ph'=>$phone, ':u'=>$targetUid]);
        exit(json_encode(['code'=>1, 'msg'=>'已保存']));
    }
    
    if ($act === 'reset_pwd') {
        $newPwd = trim($_POST['new_pwd'] ?? '');
        if (strlen($newPwd) < 6) exit(json_encode(['code'=>-1, 'msg'=>'密码至少 6 位']));
        $hash = getMd5Pwd($newPwd, $targetUid);
        $DB->exec("UPDATE pay_user SET pwd=:p WHERE uid=:u", [':p'=>$hash, ':u'=>$targetUid]);
        exit(json_encode(['code'=>1, 'msg'=>"新密码：{$newPwd}"]));
    }
    
    if ($act === 'add_money') {
        $amount = (float)($_POST['amount'] ?? 0);
        $remark = trim($_POST['remark'] ?? '');
        if ($amount <= 0) exit(json_encode(['code'=>-1, 'msg'=>'金额必须大于 0']));
        if ($amount > 100000) exit(json_encode(['code'=>-1, 'msg'=>'单次上限 100000']));
        
        // 检查上级余额
        $myMoney = (float)$DB->getColumn("SELECT money FROM pay_user WHERE uid=:u", [':u'=>$uid]);
        if ($myMoney < $amount) exit(json_encode(['code'=>-1, 'msg'=>"你的余额不足（当前 ¥{$myMoney}）"]));
        
        // 从上级扣
        changeUserMoney($uid, $amount, false, '划款给下级['.$targetUid.']'.($remark?'：'.$remark:''), null);
        // 给下级加
        changeUserMoney($targetUid, $amount, true, '上级划款['.$uid.']'.($remark?'：'.$remark:''), null);
        
        $new = (float)$DB->getColumn("SELECT money FROM pay_user WHERE uid=:u", [':u'=>$targetUid]);
        $myNew = (float)$DB->getColumn("SELECT money FROM pay_user WHERE uid=:u", [':u'=>$uid]);
        exit(json_encode(['code'=>1, 'msg'=>"✅ 已给下级充值 ¥{$amount}\n你的余额：¥{$myNew}\n下级余额：¥{$new}"]));
    }

    if ($act === 'sub_money') {
        $amount = (float)($_POST['amount'] ?? 0);
        $remark = trim($_POST['remark'] ?? '上级扣款');
        if ($amount <= 0) exit(json_encode(['code'=>-1, 'msg'=>'金额必须大于 0']));
        
        $old = (float)$target['money'];
        if ($old < $amount) exit(json_encode(['code'=>-1, 'msg'=>"下级余额不足（当前 ¥{$old}）"]));
        changeUserMoney($targetUid, $amount, false, '上级扣款：' . $remark, null);
        $new = (float)$DB->getColumn("SELECT money FROM pay_user WHERE uid=:u", [':u'=>$targetUid]);
        exit(json_encode(['code'=>1, 'msg'=>"扣款成功：¥{$old} → ¥{$new}"]));
    }

    if ($act === 'delete') {
        // 只有上级的直属下级能删
        if ((int)$target['upid'] !== $uid) exit(json_encode(['code'=>-1, 'msg'=>'只能删除直接下级']));
        if ((int)$target['money'] > 0) exit(json_encode(['code'=>-1, 'msg'=>'下级余额不为 0，无法删除']));
        if ((int)$DB->getColumn("SELECT COUNT(*) FROM pay_user WHERE upid=:u", [':u'=>$targetUid])) {
            exit(json_encode(['code'=>-1, 'msg'=>'该下级还有下级，无法删除']));
        }
        $DB->exec("DELETE FROM pay_user WHERE uid=:u", [':u'=>$targetUid]);
        exit(json_encode(['code'=>1, 'msg'=>'已删除', 'redir'=>1]));
    }
    
    exit(json_encode(['code'=>-1, 'msg'=>'未知操作']));
}

$title = '编辑下级';
include './head.php';
?>
<style>
.ed-card{background:#fff;border-radius:14px;padding:28px;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:20px;max-width:680px;margin-left:auto;margin-right:auto;}
.fm-row{margin-bottom:18px;}
.fm-row label{display:block;font-size:13px;color:#333;font-weight:600;margin-bottom:6px;}
.fm-row input,.fm-row select{width:100%;padding:11px 14px;border:1px solid #d9e2ec;border-radius:8px;font-size:14px;box-sizing:border-box;}
.btn{background:linear-gradient(135deg,#1677ff,#0e4fb8);color:#fff;border:none;padding:12px 32px;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;}
.btn-red{background:linear-gradient(135deg,#e74c3c,#c0392b);}
.btn-orange{background:linear-gradient(135deg,#f59e0b,#d97706);}
.tip{background:#f0f7ff;border-left:3px solid #1677ff;padding:12px 16px;border-radius:6px;margin-bottom:16px;font-size:13px;}
.tag-lv{display:inline-block;padding:2px 10px;border-radius:8px;font-size:12px;font-weight:700;background:#dbeafe;color:#1e40af;}
</style>

<div id="content" class="app-content" role="main">
<div class="app-content-body">
<div class="bg-light lter b-b wrapper-md">
  <h1 class="m-n font-thin h3"><i class="fa fa-edit"></i> 编辑下级 [UID <?php echo $targetUid;?>]</h1>
</div>
<div class="wrapper-md">

  <div class="ed-card">
    <div class="tip">
      账号：<b><?php echo htmlspecialchars($target['username'] ?: '—');?></b>
      &nbsp;&nbsp;<span class="tag-lv">L<?php echo $target['sub_level'];?></span>
      &nbsp;&nbsp;余额：<b style="color:#07c160;">¥<?php echo number_format((float)$target['money'], 2);?></b>
    </div>

    <div class="fm-row">
      <label>分润比例（%），下级收款时按比例分给我</label>
      <input type="number" id="rate" min="0" max="50" step="0.01" value="<?php echo (float)$target['rate'];?>">
    </div>

    <div class="fm-row">
      <label>收款权限</label>
      <select id="pay">
        <option value="1" <?php echo (int)$target['pay']===1?'selected':'';?>>✅ 开启（下级可以收款）</option>
        <option value="0" <?php echo (int)$target['pay']===0?'selected':'';?>>⛔ 关闭（下级无法收款）</option>
      </select>
    </div>

    <div class="fm-row">
      <label>邮箱</label>
      <input type="email" id="email" value="<?php echo htmlspecialchars($target['email'] ?? '');?>">
    </div>

    <div class="fm-row">
      <label>手机号</label>
      <input type="text" id="phone" value="<?php echo htmlspecialchars($target['phone'] ?? '');?>">
    </div>

    <button class="btn" onclick="doSave()">💾 保存修改</button>
    <button class="btn btn-orange" onclick="doResetPwd()" style="margin-left:8px;">🔑 重置密码</button>
    <button class="btn" style="background:linear-gradient(135deg,#07c160,#059948);margin-left:8px;" onclick="doAddMoney()">➕ 增加余额</button>
    <?php if ((int)$target['upid'] === $uid): ?>
    <button class="btn btn-red" onclick="doDelete()" style="margin-left:8px;float:right;">🗑 删除该下级</button>
    <?php endif; ?>
  </div>

</div>
</div>
</div>

<script>
function post(data) {
  var fd = new FormData();
  for (var k in data) fd.append(k, data[k]);
  return fetch('./sub_edit.php?uid=<?php echo $targetUid;?>', {method:'POST', body:fd}).then(r=>r.json());
}
function doSave() {
  post({
    act:'save',
    uid:<?php echo $targetUid;?>,
    rate: document.getElementById('rate').value,
    pay: document.getElementById('pay').value,
    email: document.getElementById('email').value.trim(),
    phone: document.getElementById('phone').value.trim()
  }).then(d=>{ alert(d.msg); if(d.code===1) location.reload(); });
}
function doResetPwd() {
  var p = prompt('输入新密码（至少 6 位）');
  if (!p) return;
  if (p.length < 6) { alert('至少 6 位'); return; }
  post({act:'reset_pwd', uid:<?php echo $targetUid;?>, new_pwd:p}).then(d=>alert(d.msg));
}
function doAddMoney() {
  var amt = prompt('输入要增加的金额（¥）：\n（从你的余额划给下级）');
  if (!amt) return;
  amt = parseFloat(amt);
  if (!amt || amt <= 0) { alert('金额必须大于 0'); return; }
  var remark = prompt('备注（可选）：', '上级充值') || '上级充值';
  post({act:'add_money', uid:<?php echo $targetUid;?>, amount:amt, remark:remark}).then(d=>{
    alert(d.msg);
    if (d.code === 1) location.reload();
  });
}

function doSubMoney() {
  var amt = prompt('输入要扣减的金额（¥）：\n（从下级余额划给你）');
  if (!amt) return;
  amt = parseFloat(amt);
  if (!amt || amt <= 0) { alert('金额必须大于 0'); return; }
  var remark = prompt('备注（可选）：', '上级扣款') || '上级扣款';
  post({act:'sub_money', uid:<?php echo $targetUid;?>, amount:amt, remark:remark}).then(d=>{
    alert(d.msg);
    if (d.code === 1) location.reload();
  });
}

function doDelete() {
  if (!confirm('确定删除该下级吗？（不可恢复）')) return;
  post({act:'delete', uid:<?php echo $targetUid;?>}).then(d=>{
    alert(d.msg);
    if (d.code===1) location.href='./sub_list.php';
  });
}
</script>
<?php include './foot.php'; ?>