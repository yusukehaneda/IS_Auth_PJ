<?php
/**
 * ログイン開始
 *   state / nonce をセッションに保存し、ブラウザを Keycloak の認可エンドポイントへ送る
 */
declare(strict_types=1);
require_once __DIR__ . '/../lib/oidc.php';

start_session();
if (current_user()) {
    redirect('/');
}
try {
    // まず Keycloak の .well-known を（サーバーから直接）読み、そのあと Keycloak へリダイレクトする
    oidc_client()->authenticate();
} catch (Throwable $e) {
    oidc_error_page($e);
}
