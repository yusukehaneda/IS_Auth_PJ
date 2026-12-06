<?php
/**
 * 学習用：ID トークン / アクセストークン（JWT）を表示する
 *   ※ 本番のアプリではトークンを画面に出さないこと
 */
declare(strict_types=1);
require_once __DIR__ . '/../lib/oidc.php';
require_once __DIR__ . '/../lib/layout.php';

start_session();
if (!current_user()) {
    redirect('/');
}
$tokens = [
    'ID トークン'      => $_SESSION['idToken'] ?? '',
    'アクセストークン' => $_SESSION['accessToken'] ?? '',
];
$json = fn($a) => json_encode($a, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

page_header('トークン');
foreach ($tokens as $label => $jwt): ?>
<section class="card">
  <h2><?= h($label) ?></h2>
  <p class="muted">JWT は「ヘッダー.ペイロード.署名」を「.」でつないだ文字列です。ヘッダーとペイロードは Base64URL でエンコードされているだけなので、誰でも読めます（暗号化ではない）。</p>
  <h3>生データ</h3>
  <pre class="xml"><?= h($jwt) ?></pre>
  <h3>ヘッダー</h3>
  <pre class="xml"><?= h($json(jwt_part($jwt, 0))) ?></pre>
  <h3>ペイロード</h3>
  <pre class="xml"><?= h($json(jwt_part($jwt, 1))) ?></pre>
</section>
<?php endforeach; ?>
<p><a class="btn btn-ghost" href="/">トップへ戻る</a></p>
<?php
page_footer();
