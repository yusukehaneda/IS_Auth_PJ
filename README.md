# IS_Auth_PJ ― Keycloak で SSO（シングルサインオン）を体験しよう

インフラセキュリティ実習の教材です。
AWS Academy 上に **Keycloak（IdP）** を立て、**Zabbix** と **キャンパスポータル（PHP アプリ）** の
2 つのサービスを SAML でつなぎます。
「1 回ログインすれば、もう 1 つのサービスにはパスワードなしで入れる」──これが SSO です。

![構成図](images/architecture.svg)

## このハンズオンでできるようになること

- IdP（認証する側）と SP（サービス側）の役割の違いを説明できる
- Keycloak で realm・クライアント・ユーザー・マッパーを設定できる
- SAML の「アサーション」「署名」「証明書」の関係を説明できる
- 複数のサービス間で SSO を動かし、その仕組みを確認できる
- （発展）シングルログアウト（SLO）を自分で設定できる
- （発展）同じ Keycloak で OpenID Connect（OIDC）のアプリもつなぎ、SAML と比較できる

## 手順書とこのリポジトリの使い分け

| 見るもの | 使い方 |
|---|---|
| **手順書**（授業で配布） | 画面の操作と説明。スクリーンショット付き |
| **このリポジトリの [コピペ集](commands/README.md)** | 手順書で「**GitHub の ○.○**」と指示されたら、ここからコマンドや入力値をコピーする |

| 章 | コピペ集 | 作業するサーバー |
|---|---|---|
| 0. はじめに | [00-overview.md](commands/00-overview.md) | ― |
| 1. Zabbix の HTTPS 化 | [01-zabbix-https.md](commands/01-zabbix-https.md) | Zabbix |
| 2. Keycloak サーバーの構築 | [02-keycloak-server.md](commands/02-keycloak-server.md) | Keycloak |
| 3. realm とユーザーの準備 | [03-keycloak-realm.md](commands/03-keycloak-realm.md) | ブラウザ |
| 4. Zabbix を SAML でつなぐ | [04-zabbix-saml.md](commands/04-zabbix-saml.md) | ブラウザ / Zabbix |
| 5. キャンパスポータルを立てる | [05-portal.md](commands/05-portal.md) | Portal |
| 6. SSO を体験する | [06-sso-test.md](commands/06-sso-test.md) | ブラウザ |
| 7. 発展：OIDC 版ポータル | [07-advanced-oidc.md](commands/07-advanced-oidc.md) | Portal |
| 8. トラブルシューティング | [08-troubleshooting.md](commands/08-troubleshooting.md) | ― |

## リポジトリの中身

```
IS_Auth_PJ/
├── commands/        コピペ集（手順書の章ごと）
├── keycloak/        Keycloak の docker-compose.yml
├── portal-saml/     キャンパスポータル（SAML 版・本編）
└── portal-oidc/     キャンパスポータル（OIDC 版・発展課題）
```

## 動作確認した環境（2026 年 12 月）

| ソフトウェア | バージョン |
|---|---|
| Ubuntu（Keycloak / Portal サーバー） | 26.04 LTS |
| Docker Engine / Compose | 29.10 / v5.8 |
| Keycloak | 26.8.2 |
| Zabbix | 7.4（Ubuntu 24.04 に apt でインストール済みのもの） |
| PHP | 8.4（php:8.4-apache イメージ） |
| onelogin/php-saml | 4.6.0 |
| jumbojett/openid-connect-php | 1.0.2 |

> **注意**：この教材は学習用です。自己署名証明書・初期パスワード・`admin/admin` などは
> 本番環境では使わないでください。

## ライセンス

[MIT License](LICENSE)
