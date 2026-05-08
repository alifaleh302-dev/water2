<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>تسجيل الدخول | محطة الحمزي للمياه</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;900&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Cairo',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;
  background:linear-gradient(135deg,#0a0f1e 0%,#0d1b3e 40%,#071428 100%);overflow:hidden;position:relative}
body::before{content:'';position:absolute;width:600px;height:600px;background:radial-gradient(circle,rgba(0,122,255,.15) 0%,transparent 70%);
  top:-100px;right:-100px;pointer-events:none}
body::after{content:'';position:absolute;width:400px;height:400px;background:radial-gradient(circle,rgba(0,212,170,.1) 0%,transparent 70%);
  bottom:-50px;left:-50px;pointer-events:none}
.login-card{background:rgba(255,255,255,.04);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,.08);
  border-radius:24px;padding:48px 40px;width:100%;max-width:420px;position:relative;z-index:1;
  box-shadow:0 24px 64px rgba(0,0,0,.4)}
.logo{text-align:center;margin-bottom:36px}
.logo-icon{width:72px;height:72px;background:linear-gradient(135deg,#007aff,#00d4aa);border-radius:20px;
  display:flex;align-items:center;justify-content:center;margin:0 auto 16px;
  box-shadow:0 8px 24px rgba(0,122,255,.4)}
.logo-icon svg{width:36px;height:36px;fill:white}
.logo h1{color:#fff;font-size:22px;font-weight:700;margin-bottom:4px}
.logo p{color:rgba(255,255,255,.5);font-size:13px}
.form-group{margin-bottom:20px}
.form-group label{display:block;color:rgba(255,255,255,.8);font-size:13px;font-weight:600;margin-bottom:8px}
.form-control{width:100%;padding:14px 16px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);
  border-radius:12px;color:#fff;font-family:'Cairo',sans-serif;font-size:14px;transition:all .3s;outline:none}
.form-control:focus{border-color:#007aff;background:rgba(0,122,255,.08);box-shadow:0 0 0 3px rgba(0,122,255,.15)}
.form-control::placeholder{color:rgba(255,255,255,.3)}
.btn-login{width:100%;padding:15px;background:linear-gradient(135deg,#007aff,#0055cc);border:none;border-radius:12px;
  color:#fff;font-family:'Cairo',sans-serif;font-size:16px;font-weight:700;cursor:pointer;
  transition:all .3s;margin-top:8px;letter-spacing:.3px}
.btn-login:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(0,122,255,.5)}
.btn-login:active{transform:translateY(0)}
.alert-error{background:rgba(255,59,48,.1);border:1px solid rgba(255,59,48,.3);color:#ff3b30;
  border-radius:10px;padding:12px 16px;margin-bottom:20px;font-size:13px;text-align:center}
.demo-hint{text-align:center;margin-top:20px;color:rgba(255,255,255,.35);font-size:12px;line-height:1.8}
.demo-hint span{color:rgba(0,212,170,.7);font-weight:600}
.particles{position:absolute;inset:0;overflow:hidden;pointer-events:none}
.particle{position:absolute;width:2px;height:2px;background:rgba(255,255,255,.3);border-radius:50%;animation:float linear infinite}
@keyframes float{0%{transform:translateY(100vh) scale(0);opacity:0}10%{opacity:1}90%{opacity:.5}100%{transform:translateY(-10vh) scale(1.5);opacity:0}}
</style>
</head>
<body>
<div class="particles">
<?php for($i=0;$i<20;$i++): $left=rand(0,100);$dur=rand(8,20);$delay=rand(0,15); ?>
<div class="particle" style="left:<?=$left?>%;animation-duration:<?=$dur?>s;animation-delay:-<?=$delay?>s;width:<?=rand(1,3)?>px;height:<?=rand(1,3)?>px"></div>
<?php endfor; ?>
</div>

<div class="login-card">
  <div class="logo">
    <div class="logo-icon">
      <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/></svg>
    </div>
    <h1>محطة الحمزي للمياه</h1>
    <p>نظام إدارة متكامل</p>
  </div>

  <?php if(!empty($error)): ?>
  <div class="alert-error"><?=e($error)?></div>
  <?php endif; ?>

  <form method="POST" action="/auth/login">
    <div class="form-group">
      <label>اسم المستخدم</label>
      <input type="text" name="username" class="form-control" placeholder="أدخل اسم المستخدم" required autofocus value="<?=e($_POST['username']??'')?>">
    </div>
    <div class="form-group">
      <label>كلمة المرور</label>
      <input type="password" name="password" class="form-control" placeholder="أدخل كلمة المرور" required>
    </div>
    <button type="submit" class="btn-login">دخول النظام</button>
  </form>
  <div class="demo-hint">
    للتجربة: <span>admin</span> / <span>password</span>
  </div>
</div>
</body>
</html>
