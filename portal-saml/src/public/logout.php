<?php
/**
 * ログアウト（SP-initiated SLO）
 *   1. このポータルのセッションを消す
 *   2. Keycloak に LogoutRequest を送る
 *      → Keycloak は SSO セッションを終了し、同じセッションでログインしていた
 *        他のアプリ（Zabbix など）にもログアウトを伝える（Single Logout）
 */
declare(strict_types=1);
require_once __DIR__ . '/../lib/saml.php';

start_session();
$user = current_user();

// 1. ローカルセッションの破棄
$_SESSION = [];
session_destroy();

if (!$user) {
    redirect('/');
}

// 2. Keycloak へ LogoutRequest（終わったら sls.php に LogoutResponse が返ってくる）
saml_auth()->logout(
    base_url() . '/',          // ログアウト完了後に戻る URL
    [],
    $user['nameId'],
    $user['sessionIndex'],
    false,
    $user['nameIdFormat']
);
