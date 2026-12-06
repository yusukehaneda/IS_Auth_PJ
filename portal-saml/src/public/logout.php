<?php
/**
 * ログアウト
 *   SAML_SLO=false（既定）: このポータルのセッションだけを消す
 *   SAML_SLO=true          : さらに Keycloak に LogoutRequest を送る（シングルログアウト。発展課題）
 */
declare(strict_types=1);
require_once __DIR__ . '/../lib/saml.php';

start_session();
$user = current_user();

// ローカルセッションの破棄
$_SESSION = [];
session_destroy();

if (!$user) {
    redirect('/');
}

if (!filter_var(env('SAML_SLO', 'false'), FILTER_VALIDATE_BOOLEAN)) {
    start_session();
    session_regenerate_id(true);
    flash('ポータルからログアウトしました。');
    redirect('/');
}

// Keycloak へ LogoutRequest（終わったら sls.php に LogoutResponse が返ってくる）
saml_auth()->logout(
    base_url() . '/',          // ログアウト完了後に戻る URL
    [],
    $user['nameId'],
    $user['sessionIndex'],
    false,
    $user['nameIdFormat']
);
