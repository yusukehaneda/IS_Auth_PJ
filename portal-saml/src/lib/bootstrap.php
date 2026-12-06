<?php
/**
 * 共通処理：設定の読み込み・セッション開始・小さなヘルパー
 */
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

/** 環境変数（docker-compose の .env）を読む */
function env(string $name, string $default = ''): string
{
    $v = getenv($name);
    return ($v === false || $v === '') ? $default : trim($v);
}

/** HTML エスケープ */
function h(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

/** アプリの URL（末尾の / なし） */
function base_url(): string
{
    return rtrim(env('PORTAL_BASE_URL'), '/');
}

/**
 * セッション開始
 *  - Cookie 名をアプリ固有にする（同じホストの別アプリと衝突させない）
 *  - Secure / HttpOnly / SameSite=Lax
 *    SAML Response は Keycloak から「別サイトからの POST」で届くため、
 *    Lax の Cookie はそのリクエストには付かない。本アプリは ACS で
 *    新しいセッションを作り直すので問題ない（手順書のコラム参照）。
 */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('PORTAL_SAML_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** ログイン中ユーザー（未ログインなら null） */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** 画面下部などに出す一度きりのメッセージ */
function flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'] = $msg;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}
