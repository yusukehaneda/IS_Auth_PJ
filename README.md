# IS_Auth_PJ ― Keycloak で SSO（シングルサインオン）を体験しよう

インフラセキュリティ実習の教材です。
AWS Academy 上に **Keycloak（IdP）** を立て、**Zabbix** と **キャンパスポータル（PHP アプリ）** の
2 つのサービスを SAML でつなぎます。
「1 回ログインすれば、もう 1 つのサービスにはパスワードなしで入れる」──これが SSO です。

![構成図](docs/images/architecture.svg)

## このハンズオンでできるようになること

- IdP（認証する側）と SP（サービス側）の役割の違いを説明できる
- Keycloak で realm・クライアント・ユーザー・マッパーを設定できる
- SAML の「アサーション」「署名」「証明書」の関係を説明できる
- 複数のサービス間で SSO / シングルログアウト（SLO）を動かし、その仕組みを確認できる
- （発展）同じ Keycloak で OpenID Connect（OIDC）のアプリもつなぎ、SAML と比較できる

## 手順書

| 章 | 内容 | 作業するサーバー |
|---|---|---|
| [0. はじめに](docs/00-overview.md) | 全体像・用語・自分の環境のメモ | ― |
| [1. Zabbix の HTTPS 化](docs/01-zabbix-https.md) | 自己署名証明書で Zabbix を https にする | Zabbix |
| [2. Keycloak サーバーの構築](docs/02-keycloak-server.md) | EC2 作成・Docker・Keycloak 起動 | Keycloak |
| [3. realm とユーザーの準備](docs/03-keycloak-realm.md) | realm `campus`・testuser・IdP 証明書 | ブラウザ |
| [4. Zabbix を SAML でつなぐ](docs/04-zabbix-saml.md) | Keycloak と Zabbix の設定 | ブラウザ / Zabbix |
| [5. キャンパスポータルを立てる](docs/05-portal.md) | EC2 作成・アプリ起動・Keycloak 設定 | Portal |
| [6. SSO を体験する](docs/06-sso-test.md) | SSO・セッション・SAML の中身・SLO・考察 | ブラウザ |
| [7. 発展：OIDC 版ポータル](docs/07-advanced-oidc.md) | OpenID Connect でもつないで比較 | Portal |
| [8. トラブルシューティング](docs/08-troubleshooting.md) | よくあるエラーと対処 | ― |

PDF 版: [IS_Auth_PJ_手順書.pdf](IS_Auth_PJ_手順書.pdf)

## リポジトリの中身

```
IS_Auth_PJ/
├── docs/            手順書（Markdown）とスクリーンショット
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
