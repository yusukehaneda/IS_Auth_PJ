<?php
/**
 * ACS（Assertion Consumer Service）
 *   Keycloak から POST される SAML Response を検証し、ログイン状態にする
 */
declare(strict_types=1);
require_once __DIR__ . '/../lib/saml.php';
require_once __DIR__ . '/../lib/layout.php';

start_session();
$auth = saml_auth();

// 署名・宛先・有効期限などを検証（失敗するとエラーが入る）
try {
    $auth->processResponse();
    $errors = $auth->getErrors();
} catch (Throwable $e) {
    // 証明書そのものが壊れている（読めない）場合などは例外になる
    $errors = ['exception: ' . $e->getMessage()];
}

if ($errors || !$auth->isAuthenticated()) {
    http_response_code(403);
    page_header('ログイン失敗');
    ?>
    <section class="card error">
      <h2>SAML Response の検証に失敗しました</h2>
      <ul><?php foreach ($errors as $e): ?><li><code><?= h($e) ?></code></li><?php endforeach; ?></ul>
      <p>理由: <code><?= h($auth->getLastErrorReason() ?? '') ?></code></p>
      <p class="muted">よくある原因: KEYCLOAK_SAML_CERT の貼り間違い / Client ID と PORTAL_BASE_URL の不一致 /
         サーバーの時刻ずれ。手順書の「トラブルシューティング」を参照。</p>
      <p><a class="btn btn-ghost" href="/">トップへ戻る</a></p>
    </section>
    <?php
    page_footer();
    exit;
}

// セッション固定攻撃対策：ログイン成功時にセッション ID を作り直す
session_regenerate_id(true);

$attrs    = $auth->getAttributes();
$xml      = $auth->getLastResponseXML();

// 表示用：Attribute の Name → FriendlyName の対応を XML から読む
$friendly = [];
$dom = new DOMDocument();
if (@$dom->loadXML($xml)) {
    $xp = new DOMXPath($dom);
    $xp->registerNamespace('saml', 'urn:oasis:names:tc:SAML:2.0:assertion');
    foreach ($xp->query('//saml:Attribute[@FriendlyName]') as $a) {
        $friendly[$a->getAttribute('Name')] = $a->getAttribute('FriendlyName');
    }
}

$first = fn(string ...$keys) => array_reduce(
    $keys,
    fn($carry, $k) => $carry ?? ($attrs[$k][0] ?? null),
    null
);

$username = $first('username') ?? $auth->getNameId();
$given    = $first('urn:oid:2.5.4.42', 'firstName');
$sn       = $first('urn:oid:2.5.4.4', 'lastName');
$display  = trim(($given ?? '') . ' ' . ($sn ?? '')) ?: $username;

$_SESSION['user'] = [
    'username'      => $username,
    'displayName'   => $display,
    'attributes'    => $attrs,
    'friendlyNames' => $friendly,
    'nameId'        => $auth->getNameId(),
    'nameIdFormat'  => $auth->getNameIdFormat(),
    'sessionIndex'  => $auth->getSessionIndex(),
    'loginAt'       => date('Y-m-d H:i:s'),
];
$_SESSION['lastResponseXml'] = $xml;

flash('SAML でログインしました（ユーザー: ' . $username . '）');

// RelayState は自サイト内の URL のときだけ従う（オープンリダイレクト対策）
$relay = $_POST['RelayState'] ?? '';
if (is_string($relay) && str_starts_with($relay, base_url() . '/')) {
    redirect($relay);
}
redirect('/');
