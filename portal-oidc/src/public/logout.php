<?php
/**
 * ログアウト（RP-initiated logout）
 *   ローカルセッションを消し、Keycloak の end_session_endpoint へ移動する
 *   → Keycloak の SSO セッションが終了する
 */
declare(strict_types=1);
require_once __DIR__ . '/../lib/oidc.php';

start_session();
$idToken = $_SESSION['idToken'] ?? null;
$_SESSION = [];
session_destroy();

if (!$idToken) {
    redirect('/');
}
oidc_client()->signOut($idToken, base_url() . '/');
