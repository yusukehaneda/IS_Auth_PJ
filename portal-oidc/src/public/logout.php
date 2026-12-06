<?php
/**
 * ログアウト
 *   OIDC_SLO=false（既定）: このポータルのセッションだけを消す
 *   OIDC_SLO=true          : さらに Keycloak の end_session_endpoint へ移動し、
 *                            Keycloak の SSO セッションも終了する（RP-initiated logout。発展課題）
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

if (!filter_var(env('OIDC_SLO', 'false'), FILTER_VALIDATE_BOOLEAN)) {
    start_session();
    session_regenerate_id(true);
    flash('ポータルからログアウトしました。');
    redirect('/');
}

oidc_client()->signOut($idToken, base_url() . '/');
