<?php
/** トップページ */
declare(strict_types=1);
require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/layout.php';

start_session();
$user = current_user();

page_header('トップ');

if (!$user): ?>
  <section class="hero">
    <h1>キャンパスポータルへようこそ</h1>
    <p>学内アカウント（Keycloak）でログインしてください。<br>
       一度ログインすると、Zabbix など他のサービスにもパスワードなしで入れます。</p>
    <a class="btn btn-primary btn-lg" href="/login.php">学内アカウントでログイン（SSO）</a>
    <p class="note">このアプリ自身はパスワードを一切保存・確認していません。</p>
  </section>
<?php else:
    $zabbix = rtrim(env('ZABBIX_URL'), '/');
    $oidc   = rtrim(env('OIDC_PORTAL_URL'), '/');
?>
  <section class="welcome">
    <h1>ようこそ、<?= h($user['displayName']) ?> さん</h1>
    <p>Keycloak での認証結果（SAML アサーション）を受け取り、ログインしました。
       ログイン時刻: <?= h($user['loginAt']) ?></p>
  </section>

  <section class="card">
    <h2>SSO で使えるサービス</h2>
    <p class="muted">下のリンクを開くと、Keycloak のセッションが使われるため<strong>パスワードを聞かれずに</strong>ログインできます。</p>
    <div class="services">
      <?php if ($zabbix): ?>
      <a class="service" href="<?= h($zabbix) ?>/index_sso.php" target="_blank" rel="noopener">
        <span class="svc-icon zbx">Z</span>
        <span><strong>Zabbix</strong><br><small>サーバー監視（SAML）</small></span>
      </a>
      <?php endif; ?>
      <?php if ($oidc): ?>
      <a class="service" href="<?= h($oidc) ?>/login.php" target="_blank" rel="noopener">
        <span class="svc-icon oidc">O</span>
        <span><strong>キャンパスポータル OIDC 版</strong><br><small>発展課題（OpenID Connect）</small></span>
      </a>
      <?php endif; ?>
    </div>
  </section>

  <section class="card">
    <h2>受け取った属性（SAML Attribute）</h2>
    <table>
      <thead><tr><th>Name</th><th>FriendlyName</th><th>値</th></tr></thead>
      <tbody>
      <?php foreach ($user['attributes'] as $name => $values): ?>
        <tr>
          <td><code><?= h($name) ?></code></td>
          <td><?= h($user['friendlyNames'][$name] ?? '') ?></td>
          <td><?= h(implode(', ', $values)) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <section class="card">
    <h2>SAML セッション情報</h2>
    <dl class="kv">
      <dt>IdP（Issuer）</dt><dd><code><?= h(env('KEYCLOAK_REALM_URL')) ?></code></dd>
      <dt>NameID</dt><dd><code><?= h($user['nameId']) ?></code></dd>
      <dt>NameID Format</dt><dd><code><?= h($user['nameIdFormat']) ?></code></dd>
      <dt>SessionIndex</dt><dd><code><?= h($user['sessionIndex']) ?></code></dd>
    </dl>
    <p><a class="btn btn-ghost" href="/debug.php">SAML Response の中身（XML）を見る</a></p>
  </section>
<?php endif;

page_footer();
