<?php
/**
 * ログイン開始（SP-initiated SSO）
 *   AuthnRequest を作り、ブラウザを Keycloak へリダイレクトする
 */
declare(strict_types=1);
require_once __DIR__ . '/../lib/saml.php';

start_session();
if (current_user()) {
    redirect('/');
}

saml_auth()->login(base_url() . '/');   // 引数はログイン後に戻る URL（RelayState）
