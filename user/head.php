<?php
@header('Content-Type: text/html; charset=UTF-8');
if($userrow['status']==0){
	sysmsg('你的商户由于违反相关法律法规与《<a href="/?mod=agreement">'.$conf['sitename'].'用户协议</a>》，已被禁用！');
}
// ===== 强制二次验证拦截 =====
$__current_script = basename($_SERVER['SCRIPT_NAME'] ?? '');
$__skip = ['force_bind.php', 'login.php', 'logout.php', 'findpwd.php'];
if (($userrow['bind_required'] ?? 0) == 1
    && empty($userrow['totp_open'])
    && !in_array($__current_script, $__skip)) {
    header('Location: ./force_bind.php');
    exit;
}

switch($conf['user_style']){
	case 1: $style=['bg-black','bg-black','bg-white']; break;
	case 2: $style=['bg-dark','bg-white','bg-dark']; break;
	case 3: $style=['bg-dark','bg-dark','bg-light']; break;
	case 4: $style=['bg-info','bg-info','bg-black']; break;
	case 5: $style=['bg-info','bg-info','bg-white']; break;
	case 6: $style=['bg-primary','bg-primary','bg-dark']; break;
	case 7: $style=['bg-primary','bg-primary','bg-white']; break;
	default: $style=['bg-black','bg-white','bg-black']; break;
}
$groupconfig = getGroupConfig($userrow['gid']);
$conf = array_merge($conf, $groupconfig);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8" />
  <title><?php echo $title?> | <?php echo $conf['sitename']?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
  <link rel="stylesheet" href="<?php echo $cdnpublic?>twitter-bootstrap/3.4.1/css/bootstrap.min.css" type="text/css" />
  <link rel="stylesheet" href="<?php echo $cdnpublic?>animate.css/3.7.2/animate.min.css" type="text/css" />
  <link rel="stylesheet" href="<?php echo $cdnpublic?>font-awesome/4.7.0/css/font-awesome.min.css" type="text/css" />
  <link rel="stylesheet" href="/user/assets/css/font.css" type="text/css" />
  <link rel="stylesheet" href="/user/assets/css/app.css" type="text/css" />
  <link rel="stylesheet" href="/assets/css/bootstrap-table.css?v=1"/>
  <link rel="stylesheet" href="/assets/css/theme-heimao.css?v=20261008" />
<style>
/* ========== 蓝色主题 - 内联强覆盖 ========== */
.app-header, 
header.app-header.navbar,
.app-header .navbar-header {
  background: linear-gradient(90deg, #ffffff 0%, #f5f7fa 100%) !important;
  background-image: none !important;
  box-shadow: 0 1px 0 rgba(15,23,42,.06) !important;
}
.app-header .navbar-collapse,
.app-header .bg-white,
.app-header .box-shadow {
  background: linear-gradient(90deg, #ffffff 0%, #f5f7fa 100%) !important;
  background-image: none !important;
}
.app-header .navbar-brand {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #001529 !important;
  font-weight: 600;
  line-height: 1;
}
.app-header .navbar-brand .brand-logo {
  display: block;
  width: auto;
  height: 32px;
  max-width: 160px;
  object-fit: contain;
}
.app-header .navbar-brand .brand-text {
  white-space: nowrap;
}
.app-header .navbar-brand .fa-btc { color: #1890ff !important; }

/* 顶栏右侧图标/文字 */
.app-header .nav > li > a {
  color: rgba(31,45,61,.8) !important;
}
.app-header .nav > li > a:hover {
  background: rgba(24,144,255,.08) !important;
  color: #1677ff !important;
}

/* 侧栏 */
.app-aside,
aside.app-aside,
.app-aside.bg-black {
  background: #001529 !important;
  background-image: none !important;
}
.app-aside .navi > ul > li > a {
  color: rgba(255,255,255,.75) !important;
  background: transparent !important;
  border-radius: 6px;
  margin: 2px 8px;
}
.app-aside .navi > ul > li > a:hover {
  background: #0b1f33 !important;
  color: #fff !important;
}
.app-aside .navi > ul > li.active > a,
.app-aside .navi > ul > li.open > a {
  background: linear-gradient(90deg, #1677ff 0%, #0d5cd6 100%) !important;
  color: #fff !important;
  box-shadow: inset 0 0 0 1px rgba(255,255,255,.05);
}
.app-aside .navi > ul > li.active > a .icon,
.app-aside .navi > ul > li.open > a .icon {
  color: #fff !important;
}
.app-aside .navi ul.nav-sub > li > a {
  color: rgba(255,255,255,.6) !important;
  background: rgba(255,255,255,.02) !important;
}
.app-aside .navi ul.nav-sub > li > a:hover {
  color: #fff !important;
  background: rgba(22,119,255,.08) !important;
}
.app-aside .navi .text-muted,
.app-aside .text-muted {
  color: rgba(255,255,255,.35) !important;
}
.app-aside .line.dk,
.app-aside .line {
  background: rgba(255,255,255,.08) !important;
}

/* 侧栏底部进度条 */
.app-aside .progress-bar-info { background: #1677ff !important; }
.app-aside .progress-bar-primary { background: #40a9ff !important; }

/* 侧栏折叠按钮 */
.app-header .navbar-btn,
.app-header .btn.no-shadow {
  color: rgba(31,45,61,.8) !important;
}

/* 主按钮统一蓝色 */
.btn-primary {
  background: #1677ff !important;
  border-color: #1677ff !important;
  color: #fff !important;
}
.btn-primary:hover, .btn-primary:focus, .btn-primary:active {
  background: #0d5cd6 !important;
  border-color: #0d5cd6 !important;
  color: #fff !important;
}

/* 徽章/标签 */
.badge { background: #1677ff !important; color: #fff !important; }
.bg-info { background: #1677ff !important; color: #fff !important; }
.label-warning { background: #1677ff !important; color: #fff !important; }

/* ========== 侧栏顶部公司名优化 ========== */
.app-aside .navbar-brand,
.app-aside .aside-wrap > .brand {
  padding: 15px 20px !important;
}

/* ===== XINDA UI PATCH ===== */
/* 顶栏左侧跟侧栏连成一体 */
.app-header .navbar-header,
.app-header .navbar-header.bg-black {
  background: #001529 !important;
  background-image: none !important;
  border-bottom: none !important;
}
.app-header .navbar-header .navbar-brand {
  color: #fff !important;
}
.app-header .navbar-header .navbar-brand .brand-text {
  color: #fff !important;
}
/* 侧栏底部装饰 */
.xinda-version {
  padding: 18px 20px 8px;
  color: rgba(255,255,255,.35);
  font-size: 12px;
  text-align: center;
  letter-spacing: .3px;
}
.xinda-version .dot {
  display: inline-block;
  width: 6px; height: 6px;
  background: #22c55e;
  border-radius: 50%;
  margin-right: 5px;
  vertical-align: middle;
  box-shadow: 0 0 6px #22c55e;
}
/* 主内容标题更紧凑 */
.app-content-body .bg-light.lter.b-b > h1 {
  font-size: 20px;
  font-weight: 500;
}

</style>
  <link rel="stylesheet" href="/assets/css/sidebar-light.css?v=1" />




<style id="xinda-head-final">
/* ===== 顶栏一条蓝，左上角不再单独黑 ===== */
header.app-header,
header.app-header.navbar,
.app-header {
  background: linear-gradient(90deg, #0d5cd6 0%, #1677ff 100%) !important;
  background-image: linear-gradient(90deg, #0d5cd6 0%, #1677ff 100%) !important;
  border: none !important;
  box-shadow: 0 2px 8px rgba(13,92,214,.25) !important;
  height: 54px !important;
}

/* 左上角品牌区：透明，不单独黑底 */
header.app-header .navbar-header,
header.app-header .navbar-header.bg-black {
  background: transparent !important;
  background-image: none !important;
  border: none !important;
  box-shadow: none !important;
  padding: 0 20px !important;
  height: 54px !important;
}

/* 品牌文字：白色 */
header.app-header .navbar-brand,
header.app-header .navbar-brand span,
header.app-header .navbar-header .navbar-brand {
  color: #fff !important;
  font-size: 19px !important;
  font-weight: 700 !important;
  letter-spacing: .5px !important;
  padding: 0 !important;
  line-height: 54px !important;
}

/* 右上菜单区：透明 */
header.app-header .navbar-collapse,
header.app-header .collapse.navbar-collapse,
header.app-header .bg-white,
header.app-header .box-shadow,
header.app-header .pos-rlt {
  background: transparent !important;
  background-image: none !important;
  border: none !important;
  box-shadow: none !important;
}

header.app-header .nav > li > a,
header.app-header .navbar-nav > li > a {
  color: #fff !important;
  font-weight: 600 !important;
}
header.app-header .nav > li > a:hover,
header.app-header .nav > li.open > a {
  background: rgba(255,255,255,.15) !important;
  color: #fff !important;
}
header.app-header .thumb-sm img {
  border: 2px solid rgba(255,255,255,.6) !important;
}

/* 主内容给顶栏让位 */
body { padding-top: 54px !important; }
</style>

</head>
<script>
// 修补：将模板中相对 logo 路径快速替换为绝对带版本号，避免批量改模板
(function(){
  try{
    var vUrl = '/assets/img/logo.svg';
    // 替换 img[src] 中的相对路径
    document.addEventListener('DOMContentLoaded', function(){
      document.querySelectorAll('img').forEach(function(img){
        var s = img.getAttribute('src')||'';
        if(s.indexOf('/assets/img/logo.svg')!==-1 && s.indexOf('//assets/img/logo.svg')===-1){
          img.src = vUrl;
        }
      });
      // 替换内联 style 中的 background 图片
      document.querySelectorAll('[style]').forEach(function(el){
        var bg = el.style.backgroundImage || '';
        if(bg.indexOf('/assets/img/logo.svg')!==-1 && bg.indexOf('//assets/img/logo.svg')===-1){
          el.style.backgroundImage = bg.replace(/assets\/img\/logo\.png/g, '/assets/img/logo.svg');
        }
      });
      // 替换内联 <style> 内容
      document.querySelectorAll('style').forEach(function(st){
        st.innerHTML = st.innerHTML.replace(/url\((['"]?)assets\/img\/logo\.png(['"]?)\)/g, 'url($1/assets/img/logo.svg$2)');
      });
    });
  }catch(e){console && console.error && console.error(e)}
})();
</script>
<body>
<div class="app app-header-fixed  ">
  <!-- header -->
  <header id="header" class="app-header navbar" role="menu">
          <!-- navbar header -->
      <div class="navbar-header <?php echo $style[0]?>">
        <button class="pull-right visible-xs dk" ui-toggle="show" target=".navbar-collapse">
          <i class="glyphicon glyphicon-cog"></i>
        </button>
        <button class="pull-right visible-xs" ui-toggle="off-screen" target=".app-aside" ui-scroll="app">
          <i class="glyphicon glyphicon-align-justify"></i>
        </button>
        <!-- brand -->
        <a href="/user/" class="navbar-brand text-lt brand-logo-wrap"><span style="color:#fff;font-size:18px;font-weight:700;">heimaopay系统</span></a>
        <!-- / brand -->
      </div>
      <!-- / navbar header -->

      <!-- navbar collapse -->
      <div class="collapse pos-rlt navbar-collapse box-shadow <?php echo $style[1]?>">
        <!-- buttons -->
        <div class="nav navbar-nav hidden-xs">
          <a href="#" class="btn no-shadow navbar-btn" ui-toggle="app-aside-folded" target=".app">
            <i class="fa fa-dedent fa-fw text"></i>
            <i class="fa fa-indent fa-fw text-active"></i>
          </a>
        </div>
        <!-- / buttons -->

        <!-- nabar right -->
        <ul class="nav navbar-nav navbar-left">
  <li>
    <a href="javascript:;" onclick="if(history.length>1){history.back();}else{location.href='/user/';}" title="返回上一页">
      <i class="fa fa-arrow-left"></i> 返回
    </a>
  </li>
</ul>
<ul class="nav navbar-nav navbar-right">
          <li class="dropdown">
            <a href="#" data-toggle="dropdown" class="dropdown-toggle clear" data-toggle="dropdown">
              <span class="thumb-sm avatar pull-right m-t-n-sm m-b-n-sm m-l-sm">
                <img src="<?php echo ($userrow['qq'])?'/assets/img/logo.svg?x='.$userrow['qq'].'&src_uin='.$userrow['qq'].'&fid='.$userrow['qq'].'&spec=100&url_enc=0&referer=bu_interface&term_type=PC':'assets/img/user.png'?>">
                <i class="on md b-white bottom"></i>
              </span>
              <span class="hidden-sm hidden-md" style="text-transform:uppercase;"><?php echo $uid?></span> <b class="caret"></b>
            </a>
            <!-- dropdown -->
            <ul class="dropdown-menu animated fadeInRight w">
              <li>
                <a href="/user/index.php">
                  <span>用户中心</span>
                </a>
              </li>
              <li>
                <a href="/user/editinfo.php">
                  <span>修改资料</span>
                </a>
              </li>
			  <li>
                <a href="/user/userinfo.php?mod=account">
                  <span>修改密码</span>
                </a>
              </li>
              <li class="divider"></li>
              <li>
                <a ui-sref="access.signin" href="/user/login.php?logout">退出登录</a>
              </li>
            </ul>
            <!-- / dropdown -->
          </li>
        </ul>
        <!-- / navbar right -->
      </div>
      <!-- / navbar collapse -->
  </header>
  <!-- / header -->
  <!-- aside -->
  <aside id="aside" class="app-aside hidden-xs <?php echo $style[2]?>">
      <div class="aside-wrap">
        <div class="navi-wrap">

          <!-- nav -->
          <nav ui-nav class="navi clearfix">
  <?php $__isSub = ((int)$userrow['sub_level'] >= 2); ?>
  <ul class="nav">
    <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
      <span>导航</span>
    </li>
    <li class="<?php echo checkIfActive('index,')?>">
      <a href="/user/">
        <i class="glyphicon glyphicon-home icon text-primary-dker"></i>
        <span class="font-bold">用户中心</span>
      </a>
    </li>

    <?php if(!$__isSub){?>
    <li class="line dk"></li>
    <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
      <span>👤 我的账号</span>
    </li>
    <li class="<?php echo checkIfActive('userinfo,editinfo,certificate,deposit')?>">
      <a href class="auto">
        <span class="pull-right text-muted">
          <i class="fa fa-fw fa-angle-right text"></i>
          <i class="fa fa-fw fa-angle-down text-active"></i>
        </span>
        <i class="glyphicon glyphicon-leaf icon text-success-lter"></i>
        <span>个人资料</span>
      </a>
      <ul class="nav nav-sub dk">
        <li><a href="/user/userinfo.php?mod=api"><span>API信息</span></a></li>
        <li><a href="/user/editinfo.php"><span>修改资料</span></a></li>
        <li><a href="/user/userinfo.php?mod=account"><span>修改密码</span></a></li>
        <?php if($conf['cert_open']>0){?>
        <li><a href="/user/certificate.php"><span>实名认证</span></a></li>
        <?php }?>
        <?php if($conf['user_deposit']>0){?>
        <li><a href="/user/deposit.php"><span>保证金</span></a></li>
        <?php }?>
      </ul>
    </li>
    <?php }?>

    <li class="line dk"></li>
    <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
      <span>📊 经营数据</span>
    </li>
    <li class="<?php echo checkIfActive('order')?>">
      <a href="/user/order.php">
        <i class="glyphicon glyphicon-list-alt"></i>
        <span>订单记录</span>
      </a>
    </li>
    <li class="<?php echo checkIfActive('bill_upload,bill_reconcile,bill_detail')?>">
      <a href="/user/bill_upload.php">
        <i class="fa fa-file-excel-o fa-fw"></i>
        <span>对账单管理</span>
      </a>
    </li>
    <li class="<?php echo checkIfActive('record')?>">
      <a href="/user/record.php">
        <i class="glyphicon glyphicon-calendar"></i>
        <span>资金明细</span>
      </a>
    </li>

    <li class="line dk hidden-folded"></li>
    <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
      <span>📱 收款工具</span>
    </li>
    <li class="<?php echo checkIfActive('qrcode')?>">
      <a href="/user/qrcode/">
        <i class="fa fa-address-card-o fa-fw" style="color:#1677ff;"></i>
        <span>收款码管理</span>
      </a>
    </li>
    <?php if($conf['onecode']==1 || $userrow['open_code'] == 1){?>
    <li class="<?php echo checkIfActive('qrcode_route')?>">
      <a href="/user/qrcode_route.php">
        <i class="fa fa-share-alt fa-fw" style="color:#8b5cf6;"></i>
        <span>收款码路由</span>
      </a>
    </li>
    <li class="<?php echo checkIfActive('myip')?>">
    <li class="<?php echo checkIfActive('test_center')?>">
      <a href="/user/test_center.php">
        <i class="fa fa-flask fa-fw" style="color:#10b981;"></i>
        <span>功能测试中心</span>
      </a>
    </li>
      <a href="/user/myip.php">
        <i class="fa fa-map-marker fa-fw" style="color:#ef4444;"></i>
        <span>IP 检测</span>
      </a>
    </li>
    <li class="<?php echo checkIfActive('onecode')?>">
      <a href="/user/onecode.php">
        <i class="fa fa-qrcode fa-fw" style="color:#07c160;"></i>
        <span>聚合收款</span>
      </a>
    </li>
    <?php }?>
    <li class="<?php echo checkIfActive('license')?>">
      <a href="/user/license.php">
        <i class="fa fa-key fa-fw" style="color:#f59e0b;"></i>
        <span>我的激活码</span>
      </a>
    </li>
    <?php if(!empty($conf['appurl'])){?>
    <li>
      <a href="<?php echo $conf['appurl']?>" target="blank">
        <i class="fa fa-android" style="color:#3ddc84;"></i>
        <span>APP下载</span>
      </a>
    </li>
    <?php }?>

    <?php if($__isSub){?>
    <li class="line dk hidden-folded"></li>
    <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
      <span>💎 推送</span>
    </li>
    <li class="<?php echo checkIfActive('sub_push')?>">
      <a href="/user/sub_push.php">
        <i class="fa fa-paper-plane fa-fw" style="color:#1677ff;"></i>
        <span>我的推送资料</span>
      </a>
    </li>
    <?php }?>

    <?php if(!$__isSub){?>
    <li class="line dk hidden-folded"></li>
    <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
      <span>📧 邮件营销</span>
    </li>
    <li><a href="/user/mail_push.php"><i class="fa fa-envelope fa-fw" style="color:#0d47a1;"></i><span>邮件推送</span></a></li>
    <li><a href="/user/mail_marketing/index.php"><i class="fa fa-bullhorn fa-fw" style="color:#e67e22;"></i><span>邮件营销</span></a></li>
    <li><a href="/user/mail_marketing/templates.php"><i class="fa fa-file-code-o fa-fw" style="color:#8e44ad;"></i><span>邮件模板</span></a></li>
    <li><a href="/user/mail_marketing/track_sdk.php"><i class="fa fa-code fa-fw" style="color:#16a085;"></i><span>追踪接入</span></a></li>

    <li class="line dk hidden-folded"></li>
    <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
      <span>🏢 下级商户</span>
    </li>
    <li class="<?php echo checkIfActive('sub_list,sub_create,sub_edit,sub_review')?>">
      <a href="/user/sub_list.php">
        <i class="fa fa-sitemap fa-fw" style="color:#7c3aed;"></i>
        <span>下级商户管理</span>
      </a>
    </li>
    <?php if((int)$userrow['sub_level'] == 1){?>
    <li class="<?php echo checkIfActive('sub_create')?>">
      <a href="/user/sub_create.php">
        <i class="fa fa-user-plus fa-fw" style="color:#07c160;"></i>
        <span>创建下级</span>
      </a>
    </li>
    <?php }?>
    <?php if($DB->getColumn("SELECT COUNT(*) FROM pay_user WHERE upid=".(int)$userrow['uid']) > 0){?>
    <li class="<?php echo checkIfActive('sub_review')?>">
      <a href="/user/sub_review.php">
        <i class="fa fa-check-circle fa-fw" style="color:#f59e0b;"></i>
        <span>下级推送审批</span>
      </a>
    </li>
    <?php }?>

    <li class="<?php echo checkIfActive('sub_bills')?>">
      <a href="/user/sub_bills.php">
        <i class="fa fa-file-text-o fa-fw" style="color:#0ea5e9;"></i>
        <span>下级账单核对</span>
      </a>
    </li>
    <li class="<?php echo checkIfActive('sub_orders')?>">
      <a href="/user/sub_orders.php">
        <i class="fa fa-list-alt fa-fw" style="color:#e67e22;"></i>
        <span>下级订单</span>
      </a>
    </li>
    <li class="<?php echo checkIfActive('sub_qrcodes')?>">
      <a href="/user/sub_qrcodes.php">
        <i class="fa fa-qrcode fa-fw" style="color:#0ea5e9;"></i>
        <span>下级收款码</span>
      </a>
    </li>
    <li class="<?php echo checkIfActive('bill_sub')?>">
      <a href="/user/bill_sub.php">
        <i class="fa fa-balance-scale fa-fw" style="color:#16a34a;"></i>
        <span>对账中心</span>
      </a>
    </li>
    <li class="line dk hidden-folded"></li>
    <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
      <span>💎 系统服务</span>
    </li>
    <li class="<?php echo checkIfActive('service')?>">
      <a href="/user/service.php">
        <i class="fa fa-cube fa-fw" style="color:#e74c3c;font-size:15px;"></i>
        <span style="color:#e74c3c;font-weight:700;">服务续费</span>
      </a>
    </li>
    <li><a href="/user/telegram.php"><i class="fa fa-paper-plane fa-fw" style="color:#2AABEE;"></i><span>机器人管理</span></a></li>
    <?php if($conf['pay_domain_open']==1){?>
    <li class="<?php echo checkIfActive('domain')?>">
      <a href="/user/domain.php">
        <i class="glyphicon glyphicon-globe"></i>
        <span>授权域名</span>
      </a>
    </li>
    <?php }?>
    <?php }?>

    <li class="line dk hidden-folded"></li>
    <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
      <span>📚 帮助</span>
    </li>
    <?php if($__isSub){?>
    <li>
      <a href="/help/docs/下级推送指南.html" target="_blank">
        <i class="fa fa-book" style="color:#07c160;font-size:15px;"></i>
        <span style="color:#07c160;font-weight:700;">下级推送指南</span>
      </a>
    </li>
    <?php } else {?>
    <li>
      <a href="/help/docs/商户手册.html" target="_blank">
        <i class="fa fa-book" style="color:#07c160;font-size:15px;"></i>
        <span style="color:#07c160;font-weight:700;">商户手册</span>
      </a>
    </li>
    <li>
      <a href="/help/docs/商户对接文档.html" target="_blank">
        <i class="fa fa-plug" style="color:#e74c3c;"></i>
        <span>商户对接文档</span>
      </a>
    </li>
    <?php }?>
    <li>
      <a href="/help/" target="_blank">
        <i class="fa fa-question-circle" style="color:#1677ff;"></i>
        <span>帮助中心</span>
      </a>
    </li>
    <?php if(!empty($conf['qqqun'])){?>
    <li>
      <a href="<?php echo $conf['qqqun']?>" target="blank">
        <i class="fa fa-qq" style="color:#12b7f5;"></i>
        <span>产品QQ群</span>
      </a>
    </li>
    <?php }?>

    <?php if(!$__isSub){?>
    <li class="line dk hidden-folded"></li>
    <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
      <span>📦 其他</span>
    </li>
    <?php if($conf['user_transfer']==1){?>
    <li class="<?php echo checkIfActive('transfer,transfer_add')?>">
      <a href="/user/transfer.php">
        <i class="fa fa-send-o fa-fw"></i>
        <span>代付管理</span>
      </a>
    </li>
    <?php }?>
    <?php if($conf['invite_open']==1){?>
    <li class="<?php echo checkIfActive('invite')?>">
      <a href="/user/invite.php">
        <i class="fa fa-share-alt fa-fw"></i>
        <span>邀请返现</span>
      </a>
    </li>
    <?php }?>
    <?php if($conf['complain_open']==1){?>
    <li class="<?php echo checkIfActive('complain,complain_info')?>">
      <a href="/user/complain.php">
        <?php $complain_total = $DB->getColumn("SELECT count(*) from pay_complain WHERE uid=$uid AND status=0"); if($complain_total>0){echo '<b class="label bg-danger pull-right">'.$complain_total.'</b>';}?>
        <i class="fa fa-commenting fa-fw"></i>
        <span>交易投诉</span>
      </a>
    </li>
    <?php }?>
    <?php if($conf['mchrisk_open']==1){?>
    <li class="<?php echo checkIfActive('mchrisk')?>">
      <a href="/user/mchrisk.php">
        <i class="fa fa-asterisk fa-fw"></i>
        <span>商户违规记录</span>
      </a>
    </li>
    <?php }?>
    <?php }?>
  </ul>
</nav>
          <!-- nav -->

          <!-- aside footer -->
          <div class="xinda-version"><span class="dot"></span>v1.0.0 · 系统运行正常</div>
          <!-- / aside footer -->
        </div>
      </div>
  </aside>
  <!-- / aside -->
  <!-- content -->

<?php if(!empty($_SESSION['viewing_as'])){?>
<a href="/user/sub_switch.php?act=back" style="position:fixed;bottom:24px;right:24px;z-index:99999;background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;padding:14px 24px;border-radius:50px;font-weight:700;font-size:14px;text-decoration:none;box-shadow:0 4px 18px rgba(245,158,11,.5);display:flex;align-items:center;gap:8px;animation:pulse 2s infinite;">
  <span style="font-size:18px;">👁</span> 返回我的后台
</a>
<style>
@keyframes pulse{0%,100%{transform:scale(1);}50%{transform:scale(1.05);}}
</style>
<?php }?>
