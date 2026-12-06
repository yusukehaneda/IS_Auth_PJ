# 0. はじめに

## 0.1 去年との違い

去年は「Keycloak で Zabbix にログインする」ところまでを行いました。
しかし、つながっているサービスが Zabbix 1 つだけだと、
**ログイン画面が Zabbix から Keycloak に変わっただけ**に見えてしまい、SSO の効果は実感できません。

今回はサービスをもう 1 つ（キャンパスポータル）増やし、

1. ポータルにログインする（ここで Keycloak のパスワードを 1 回だけ入力）
2. ポータルから Zabbix を開く → **パスワードを聞かれずに Zabbix に入れる**
3. ポータルでログアウトする → **Zabbix からも自動でログアウトされる**

という流れを体験します。

## 0.2 用語

| 用語 | 意味 | この実習では |
|---|---|---|
| **IdP**（Identity Provider） | 利用者を認証して「この人は誰か」を証明する側 | Keycloak |
| **SP**（Service Provider） | IdP の証明を信じてログインさせるサービス側 | Zabbix、キャンパスポータル |
| **SAML** | IdP と SP が「認証結果」をやり取りするための規格（XML） | 本編で使用 |
| **アサーション** | IdP が発行する「この人は testuser です」という証明書きの XML | IdP が電子署名を付ける |
| **realm** | Keycloak の中の「ユーザーとアプリをまとめる区画」 | `campus` |
| **クライアント** | Keycloak に登録した SP（アプリ）のこと | Zabbix 用・ポータル用 |
| **マッパー** | アサーションにどの属性（ユーザー名・メールなど）を入れるかの設定 | `username` など |
| **SSO**（Single Sign-On） | 1 回の認証で複数のサービスを使えること | |
| **SLO**（Single Logout） | 1 か所でログアウトすると、他のサービスからもログアウトされること | |
| **OIDC**（OpenID Connect） | SAML と同じ目的の別の規格（JSON / JWT） | 発展課題で使用 |

## 0.3 SAML ログインの流れ

```
ブラウザ            SP（ポータル）               IdP（Keycloak）
   |  ① ポータルを開く   |                             |
   |-------------------->|                             |
   |  ② 「Keycloak で認証してきて」(AuthnRequest)       |
   |<--------------------|                             |
   |  ③ AuthnRequest を持って Keycloak へ               |
   |-------------------------------------------------->|
   |  ④ ログイン画面（ID・パスワード入力）              |
   |<--------------------------------------------------|
   |  ⑤ 認証 OK → 署名付きアサーション (SAML Response) |
   |<--------------------------------------------------|
   |  ⑥ アサーションをポータルへ POST                   |
   |-------------------->| ⑦ 署名を IdP の証明書で検証 |
   |  ⑧ ログイン完了     |                             |
   |<--------------------|                             |
```

ポイント：

- **パスワードを受け取るのは Keycloak だけ**です。ポータルや Zabbix はパスワードを一切知りません。
- ポータルと Keycloak は**直接通信していません**。アサーションはブラウザが運びます。
  そのため、ポータルは「本当に Keycloak が発行したものか」を**電子署名**で確かめます（⑦）。
  そのために、Keycloak の**証明書（公開鍵）**をポータルと Zabbix に登録します。
- ⑤ のとき、Keycloak は「このブラウザはもう認証済み」という**セッション**を覚えます。
  次に Zabbix から ③ が来たときは ④ を飛ばして ⑤ を返します。**これが SSO の正体です。**

## 0.4 サーバー構成

| サーバー | 役割 | OS / 構築方法 | 開けるポート（セキュリティグループ） |
|---|---|---|---|
| Zabbix | SP #1 | 別の授業で構築済み（Ubuntu 24.04・apt） | 22, 80, **443** |
| Keycloak | IdP | **Ubuntu 26.04** + docker compose | 22, **8443** |
| Portal | SP #2 | **Ubuntu 26.04** + docker compose | 22, 80, **443**, **8443**（発展） |

3 台とも **Elastic IP** を割り当て、パブリック DNS 名（`ec2-xx-xx-xx-xx.compute-1.amazonaws.com`）を使います。
Elastic IP を付けないと、Learner Lab を止めるたびに名前が変わり、設定がすべてやり直しになります。

## 0.5 自分の環境のメモ（最初に埋めておこう）

この手順書では、次の**プレースホルダー**を使います。自分の値に読み替えてください。

| プレースホルダー | 意味 | 手順書のスクリーンショットでの値 | 自分の値 |
|---|---|---|---|
| `<ZABBIX_FQDN>` | Zabbix サーバーのパブリック DNS 名 | `ec2-203-0-113-20.compute-1.amazonaws.com` | |
| `<KEYCLOAK_FQDN>` | Keycloak サーバーのパブリック DNS 名 | `ec2-203-0-113-10.compute-1.amazonaws.com` | |
| `<PORTAL_FQDN>` | Portal サーバーのパブリック DNS 名 | `ec2-203-0-113-30.compute-1.amazonaws.com` | |

> スクリーンショットの `203.0.113.x` は説明用のアドレスです。皆さんの値とは違います。

設定で使う値は次のとおりです（すべて手順の中で出てきます）。

| 項目 | 値 |
|---|---|
| Keycloak 管理者 | `admin` / `admin` |
| realm 名 | `campus` |
| テストユーザー | `testuser` / `password123` |
| Zabbix の SP entity ID（= Keycloak の Client ID） | `https://<ZABBIX_FQDN>/zabbix` |
| ポータルの SP entity ID（= Keycloak の Client ID） | `https://<PORTAL_FQDN>` |
| IdP entity ID | `https://<KEYCLOAK_FQDN>:8443/realms/campus` |

> **ヒント**：EC2 にログインした状態で、そのサーバー自身のパブリック DNS 名は次のコマンドで確認できます。
>
> ```bash
> TOKEN=$(curl -sX PUT http://169.254.169.254/latest/api/token -H "X-aws-ec2-metadata-token-ttl-seconds: 300")
> curl -s -H "X-aws-ec2-metadata-token: $TOKEN" http://169.254.169.254/latest/meta-data/public-hostname; echo
> ```

## 0.6 準備するもの

- AWS Academy Learner Lab
- Zabbix サーバー（「Zabbix サーバーの構築」の授業で作ったもの）
- ブラウザ（Chrome 推奨）。拡張機能 **SAML-tracer** を入れておくと、6 章で SAML の通信を観察できます。
