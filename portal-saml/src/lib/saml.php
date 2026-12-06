<?php
/**
 * SAML（php-saml）の設定
 *
 *   SP  = このポータル
 *   IdP = Keycloak の realm
 *
 * php-saml は Zabbix の SAML 認証でも使われているライブラリです。
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use OneLogin\Saml2\Auth;
use OneLogin\Saml2\Constants;

function saml_settings(): array
{
    $sp    = base_url();
    $realm = rtrim(env('KEYCLOAK_REALM_URL'), '/');

    return [
        // true: 署名・宛先(Destination)・有効期限などを厳密にチェックする
        'strict'  => true,
        'debug'   => false,
        'baseurl' => $sp,

        // ---- SP（このポータル）----
        'sp' => [
            // Keycloak の「Client ID」と一致させる
            'entityId' => $sp,
            // ACS: Keycloak から SAML Response を受け取る URL
            'assertionConsumerService' => [
                'url'     => $sp . '/acs.php',
                'binding' => Constants::BINDING_HTTP_POST,
            ],
            // SLS: ログアウト要求/応答を受け取る URL
            'singleLogoutService' => [
                'url'     => $sp . '/sls.php',
                'binding' => Constants::BINDING_HTTP_REDIRECT,
            ],
            'NameIDFormat' => Constants::NAMEID_UNSPECIFIED,
        ],

        // ---- IdP（Keycloak）----
        'idp' => [
            'entityId' => $realm,
            'singleSignOnService' => [
                'url'     => $realm . '/protocol/saml',
                'binding' => Constants::BINDING_HTTP_REDIRECT,
            ],
            'singleLogoutService' => [
                'url'     => $realm . '/protocol/saml',
                'binding' => Constants::BINDING_HTTP_REDIRECT,
            ],
            // Keycloak の署名を検証するための証明書（公開鍵）
            'x509cert' => env('KEYCLOAK_SAML_CERT'),
        ],

        'security' => [
            // アサーションに署名が無ければ拒否する（なりすまし対策）
            'wantAssertionsSigned' => true,
            // AuthnContext の指定はしない（Keycloak 既定に任せる）
            'requestedAuthnContext' => false,
            // 同じ名前の Attribute が複数あっても受け付ける
            'allowRepeatAttributeName' => true,
        ],
    ];
}

function saml_auth(): Auth
{
    return new Auth(saml_settings());
}
