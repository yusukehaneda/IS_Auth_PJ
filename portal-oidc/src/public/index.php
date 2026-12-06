<?php
/** トップページ（OIDC 版） */
declare(strict_types=1);
require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/layout.php';

start_session();
$user = current_user();

page_header('トップ');

if (!$user): ?>
  <section class="hero">
    <h1>キャンパスポータル（OIDC 版）</h1>
    <p>こちらは OpenID Connect で Keycloak とつながっているポータルです。<br>
       SAML 版や Zabbix に既にログインしていれば、パスワードは聞かれません。</p>
    <a class="btn btn-primary btn-lg" href="/login.php">学内アカウントでログイン（SSO）</a>
  </section>
<?php else:
    $zabbix = rtrim(env('ZABBIX_URL'), '/');
    $saml   = rtrim(env('SAML_PORTAL_URL'), '/');
    $c      = $user['claims'];
?>
  <section class="welcome">
    <h1>ようこそ、<?= h($user['displayName']) ?> さん</h1>
    <p>Keycloak から ID トークンを受け取り、ログインしました。
       ログイン時刻: <?= h($user['loginAt']) ?></p>
  </section>

  <section class="card">
    <h2>SSO で使えるサービス</h2>
    <div class="services">
      <?php if ($zabbix): ?>
      <a class="service" href="<?= h($zabbix) ?>/index_sso.php" target="_blank" rel="noopener">
        <span class="svc-icon zbx">Z</span>
        <span><strong>Zabbix</strong><br><small>サーバー監視（SAML）</small></span>
      </a>
      <?php endif; ?>
      <?php if ($saml): ?>
      <a class="service" href="<?= h($saml) ?>/login.php" target="_blank" rel="noopener">
        <span class="svc-icon saml">S</span>
        <span><strong>キャンパスポータル SAML 版</strong><br><small>本編のアプリ</small></span>
      </a>
      <?php endif; ?>
    </div>
  </section>

  <section class="card">
    <h2>ID トークンの中身（クレーム）</h2>
    <table>
      <thead><tr><th>クレーム</th><th>意味</th><th>値</th></tr></thead>
      <tbody>
      <?php
      $meaning = [
          'iss' => '発行者（Keycloak の realm）', 'aud' => '受け取り先（このアプリの Client ID）',
          'sub' => 'ユーザーの一意な ID', 'exp' => '有効期限', 'iat' => '発行時刻',
          'auth_time' => 'Keycloak で実際に認証した時刻', 'nonce' => 'リプレイ攻撃対策の値',
          'sid' => 'Keycloak のセッション ID', 'preferred_username' => 'ユーザー名',
          'email' => 'メールアドレス', 'name' => '表示名',
      ];
      foreach ($c as $k => $v):
          $val = is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
          if (in_array($k, ['exp', 'iat', 'auth_time'], true) && is_numeric($v)) {
              $val .= '（' . date('Y-m-d H:i:s', (int)$v) . '）';
          }
      ?>
        <tr><td><code><?= h($k) ?></code></td><td><?= h($meaning[$k] ?? '') ?></td><td><?= h($val) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <p><a class="btn btn-ghost" href="/token.php">トークン（JWT）の生データを見る</a></p>
  </section>
<?php endif;

page_footer();
