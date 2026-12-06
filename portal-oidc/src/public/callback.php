<?php
/**
 * コールバック（Redirect URI）
 *   1. ブラウザ経由で「認可コード」を受け取る
 *   2. サーバーから Keycloak のトークンエンドポイントへ直接アクセスし、
 *      コード + Client secret と引き換えに ID トークン等を受け取る
 *   3. ID トークンの署名・iss・aud・exp・nonce を検証する
 */
declare(strict_types=1);
require_once __DIR__ . '/../lib/oidc.php';
require_once __DIR__ . '/../lib/layout.php';

start_session();
$oidc = oidc_client();

try {
    $oidc->authenticate();   // 2 と 3 をまとめて行う
} catch (Throwable $e) {
    oidc_error_page($e);
}

session_regenerate_id(true);

$claims  = (array)$oidc->getVerifiedClaims();
$idToken = $oidc->getIdToken();
$display = $claims['name'] ?? $claims['preferred_username'] ?? $claims['sub'];

$_SESSION['user'] = [
    'username'    => $claims['preferred_username'] ?? $claims['sub'],
    'displayName' => $display,
    'claims'      => $claims,
    'loginAt'     => date('Y-m-d H:i:s'),
];
$_SESSION['idToken']     = $idToken;
$_SESSION['accessToken'] = $oidc->getAccessToken();

flash('OpenID Connect でログインしました（ユーザー: ' . $_SESSION['user']['username'] . '）');
redirect('/');
