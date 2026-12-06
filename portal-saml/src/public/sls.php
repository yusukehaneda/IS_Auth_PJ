<?php
/**
 * SLS（Single Logout Service）
 *   次の 2 つを受け取る
 *   - LogoutResponse : このポータルから始めたログアウトの完了通知
 *   - LogoutRequest  : 他のアプリ（Zabbix など）でログアウトしたときに
 *                      Keycloak から届く「あなたもログアウトして」という要求
 */
declare(strict_types=1);
require_once __DIR__ . '/../lib/saml.php';

start_session();
$auth = saml_auth();

// Keycloak の設定によっては POST で届くこともあるので GET に寄せて処理する
foreach (['SAMLRequest', 'SAMLResponse', 'RelayState'] as $k) {
    if (isset($_POST[$k]) && !isset($_GET[$k])) {
        $_GET[$k] = $_POST[$k];
    }
}

$isRequest = isset($_GET['SAMLRequest']);
// processSLO はセッションを破棄し、LogoutRequest のときは Keycloak へ返す URL を返す
$redirectTo = $auth->processSLO(false, null, false, null, true);
$errors = $auth->getErrors();

start_session();   // 破棄後に新しいセッションでメッセージを表示する
if ($errors) {
    flash('ログアウト処理でエラー: ' . implode(', ', $errors) . ' / ' . ($auth->getLastErrorReason() ?? ''));
} else {
    flash($isRequest ? '他のアプリでのログアウトを受けて、ログアウトしました'
                     : 'ログアウトしました（Keycloak のセッションも終了）');
}

if ($redirectTo) {
    redirect($redirectTo);   // LogoutResponse を Keycloak へ返す
}
redirect('/');
