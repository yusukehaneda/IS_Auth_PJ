<?php
/**
 * 学習用：最後に受け取った SAML Response（XML）を表示する
 *   ※ 本番のアプリではこのようなページは作らないこと
 */
declare(strict_types=1);
require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/layout.php';

start_session();
if (!current_user()) {
    redirect('/');
}

$xml = $_SESSION['lastResponseXml'] ?? '';
$pretty = $xml;
$facts = [];

$dom = new DOMDocument();
$dom->preserveWhiteSpace = false;
$dom->formatOutput = true;
if ($xml !== '' && @$dom->loadXML($xml)) {
    $pretty = $dom->saveXML($dom->documentElement);
    $xp = new DOMXPath($dom);
    $xp->registerNamespace('samlp', 'urn:oasis:names:tc:SAML:2.0:protocol');
    $xp->registerNamespace('saml', 'urn:oasis:names:tc:SAML:2.0:assertion');
    $xp->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');
    $q = fn(string $expr) => ($n = $xp->query($expr)->item(0)) ? $n->nodeValue : '-';
    $facts = [
        '発行者（Issuer）'           => $q('/samlp:Response/saml:Issuer'),
        '宛先（Destination）'        => $q('/samlp:Response/@Destination'),
        '結果（StatusCode）'         => $q('//samlp:StatusCode/@Value'),
        '対象ユーザー（NameID）'      => $q('//saml:Subject/saml:NameID'),
        '有効期限（NotOnOrAfter）'    => $q('//saml:Conditions/@NotOnOrAfter'),
        '受け取り先（Audience）'      => $q('//saml:AudienceRestriction/saml:Audience'),
        'Response への署名'          => $xp->query('/samlp:Response/ds:Signature')->length ? 'あり' : 'なし',
        'Assertion への署名'         => $xp->query('//saml:Assertion/ds:Signature')->length ? 'あり' : 'なし',
    ];
}

page_header('SAML Response');
?>
<section class="card">
  <h2>SAML Response の要点</h2>
  <p class="muted">ポータルはこれらを検証してから「ログイン成功」と判断しています。</p>
  <dl class="kv">
  <?php foreach ($facts as $k => $v): ?>
    <dt><?= h($k) ?></dt><dd><code><?= h($v) ?></code></dd>
  <?php endforeach; ?>
  </dl>
</section>
<section class="card">
  <h2>XML 全文</h2>
  <pre class="xml"><?= h($pretty) ?></pre>
  <p><a class="btn btn-ghost" href="/">トップへ戻る</a></p>
</section>
<?php
page_footer();
