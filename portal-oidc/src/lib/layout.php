<?php
/** 画面の共通レイアウト */
declare(strict_types=1);

const APP_NAME  = 'キャンパスポータル';
const APP_BADGE = 'OIDC';

function page_header(string $title): void
{
    $user = current_user();
    ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> | <?= h(APP_NAME) ?></title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="/">
    <span class="logo">CP</span>
    <span><?= h(APP_NAME) ?></span>
    <span class="badge"><?= h(APP_BADGE) ?></span>
  </a>
  <nav>
  <?php if ($user): ?>
    <span class="who"><?= h($user['displayName']) ?> さん</span>
    <a class="btn btn-ghost" href="/logout.php">ログアウト</a>
  <?php endif; ?>
  </nav>
</header>
<main>
<?php if ($m = flash()): ?>
  <div class="flash"><?= h($m) ?></div>
<?php endif;
}

function page_footer(): void
{
    ?>
</main>
<footer class="foot">
  IS_Auth_PJ ― SSO ハンズオン用サンプルアプリ（OIDC RP / openid-connect-php）
</footer>
</body>
</html>
<?php
}
