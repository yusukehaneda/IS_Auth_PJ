<?php
/**
 * OpenID Connect（jumbojett/openid-connect-php）の設定
 *
 *   RP（Relying Party） = このポータル
 *   OP（OpenID Provider） = Keycloak の realm
 *
 * SAML 版との大きな違い：
 *   ブラウザ経由で受け取るのは「認可コード」だけで、
 *   ID トークン等はこのサーバーが Keycloak に直接（サーバー間通信で）取りに行く。
 *   そのため、このサーバーが Keycloak の HTTPS 証明書を信頼している必要がある。
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Jumbojett\OpenIDConnectClient;

function oidc_client(): OpenIDConnectClient
{
    $oidc = new OpenIDConnectClient(
        rtrim(env('KEYCLOAK_REALM_URL'), '/'),   // ここから .well-known/openid-configuration を読む
        env('OIDC_CLIENT_ID'),
        env('OIDC_CLIENT_SECRET')
    );
    $oidc->setRedirectURL(base_url() . '/callback.php');
    $oidc->addScope(['profile', 'email']);   // openid はライブラリが自動で付ける

    // 自己署名証明書の Keycloak を「信頼する」設定（検証を無効にはしない）
    $ca = env('KEYCLOAK_CA_FILE');
    if ($ca !== '') {
        $oidc->setCertPath($ca);
    }
    return $oidc;
}

/** 認証に失敗したときのエラー画面（原因を学生が読めるように表示する） */
function oidc_error_page(Throwable $e): never
{
    require_once __DIR__ . '/layout.php';
    http_response_code(403);
    page_header('ログイン失敗');
    ?>
    <section class="card error">
      <h2>OIDC の認証に失敗しました</h2>
      <p><code><?= h($e->getMessage()) ?></code></p>
      <p class="muted">よくある原因: Client secret の貼り間違い / Valid redirect URIs の設定漏れ /
         Keycloak の証明書（keycloak-ca/keycloak.crt）を置いていない・ホスト名が一致しない。</p>
      <p><a class="btn btn-ghost" href="/">トップへ戻る</a></p>
    </section>
    <?php
    page_footer();
    exit;
}

/** JWT の各部分（header / payload）を表示用にデコードする（検証はしない） */
function jwt_part(string $jwt, int $index): array
{
    $parts = explode('.', $jwt);
    if (!isset($parts[$index])) {
        return [];
    }
    $json = base64_decode(strtr($parts[$index], '-_', '+/'), false);
    return json_decode($json ?: '{}', true) ?? [];
}
