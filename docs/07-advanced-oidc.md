# 7. 発展：OIDC 版ポータル

> 作業するサーバー：**Portal サーバー**とブラウザ

**OpenID Connect（OIDC）** は SAML と同じく SSO のための規格です。
最近の Web サービスやスマホアプリでは OIDC が主流です（「Google でログイン」など）。
Keycloak は **1 つの realm で SAML と OIDC の両方**を扱えます。
同じ Portal サーバーの **8443 番ポート**で OIDC 版ポータルを動かし、3 つのサービスで SSO します。

## 7.1 SAML と OIDC の違い

| | SAML（本編） | OIDC（発展） |
|---|---|---|
| データ形式 | XML | JSON（JWT） |
| ユーザー情報の入れ物 | アサーション | **ID トークン** |
| アプリ側の呼び名 | SP | RP（Relying Party） |
| 認証結果の受け渡し | ブラウザがアサーションそのものを運ぶ | ブラウザは**認可コード**だけを運び、アプリが Keycloak に**直接**トークンを取りに行く |
| アプリの身元確認 | （今回は）なし | **Client secret**（アプリ用のパスワード）を使う |

最後の 2 行が大きな違いです。OIDC では**アプリのサーバーから Keycloak へ直接 HTTPS 通信**するため、
アプリのサーバーが **Keycloak の証明書を信頼**できる必要があります（7.3）。

## 7.2 Keycloak：OIDC クライアントを作る

1. **Clients → Create client**。Client type は **OpenID Connect**（既定）のまま。

   | 項目 | 値 |
   |---|---|
   | Client ID | `portal-oidc` |
   | Name | `Campus Portal (OIDC)` |

   ![General settings](images/kco-01-general.png)

2. **Capability config**：**Client authentication を On**、Standard flow は On のまま。

   ![Capability config](images/kco-02-capability.png)

   > Client authentication を On にすると「機密クライアント」になり、Client secret が発行されます。
   > Standard flow が、7.1 の「認可コード」を使う方式（Authorization Code Flow）です。

3. **Login settings**：

   | 項目 | 値 |
   |---|---|
   | Root URL | `https://<PORTAL_FQDN>:8443` |
   | Home URL | `https://<PORTAL_FQDN>:8443` |
   | Valid redirect URIs | `https://<PORTAL_FQDN>:8443/callback.php` |
   | Valid post logout redirect URIs | `https://<PORTAL_FQDN>:8443/*` |

   ![Login settings](images/kco-03-login-settings.png)

4. 保存後、**Credentials** タブの **Client Secret** をコピーします（目のアイコンで表示、右のボタンでコピー）。

   ![Credentials](images/kco-04-credentials.png)

> SAML のときのようなマッパー設定は不要です。
> OIDC では `profile`・`email` という**スコープ**を要求すると、名前やメールアドレスが ID トークンに入ります。

## 7.3 Portal サーバー：設定と起動

```bash
cd ~/IS_Auth_PJ/portal-oidc
cp .env.example .env
vim .env
```

```ini
PORTAL_BASE_URL=https://<PORTAL_FQDN>:8443
KEYCLOAK_REALM_URL=https://<KEYCLOAK_FQDN>:8443/realms/campus
OIDC_CLIENT_ID=portal-oidc
OIDC_CLIENT_SECRET=（7.2 でコピーした Client Secret）
KEYCLOAK_CA_FILE=/etc/keycloak-ca/keycloak.crt
ZABBIX_URL=https://<ZABBIX_FQDN>/zabbix
SAML_PORTAL_URL=https://<PORTAL_FQDN>
```

HTTPS 用の証明書は SAML 版と同じものを使います。

```bash
mkdir -p certs
cp ../portal-saml/certs/server.* certs/
```

**Keycloak の HTTPS 証明書**を取ってきて、「信頼する相手」として置きます。

```bash
mkdir -p keycloak-ca
KC=<KEYCLOAK_FQDN>
openssl s_client -connect ${KC}:8443 -servername ${KC} </dev/null 2>/dev/null \
  | openssl x509 > keycloak-ca/keycloak.crt
openssl x509 -in keycloak-ca/keycloak.crt -noout -subject     # subject=CN=<KEYCLOAK_FQDN> と出ること
```

> **なぜ必要？**
> 7.1 のとおり、OIDC 版ポータルは Keycloak に直接 HTTPS でアクセスします。
> Keycloak の証明書は自己署名なので、何もしないと「信頼できない相手」として通信が拒否されます。
> **証明書の検証を無効にする**のは手軽ですが、なりすましを許すので**やってはいけません**。
> ここでは Keycloak の証明書を明示的に「信頼する」設定にしています（`src/lib/oidc.php` の `setCertPath`）。
>
> なお、上の `openssl s_client` での取得は「その時点で通信相手が出してきた証明書」を信じる方法です。
> 本当は Keycloak サーバーの `~/IS_Auth_PJ/keycloak/certs/server.crt` を安全な方法でコピーするのが正解です。

起動します。

```bash
sudo docker compose up -d --build
```

SAML 版ポータルにも OIDC 版へのリンクを表示させます。

```bash
cd ~/IS_Auth_PJ/portal-saml
vim .env      # OIDC_PORTAL_URL=https://<PORTAL_FQDN>:8443 を設定
sudo docker compose up -d
```

## 7.4 3 つのサービスで SSO

1. 新しいシークレットウィンドウで SAML 版ポータル（`https://<PORTAL_FQDN>/`）にログインします。
2. 「SSO で使えるサービス」に **キャンパスポータル OIDC 版** が増えています。クリックします。

   ![OIDC 版へのリンク](images/oidc-01-saml-portal-links.png)

3. パスワードを聞かれずに OIDC 版ポータルにログインできます（緑色のポータル）。

   ![OIDC 版ポータル](images/oidc-02-logged-in.png)

ID トークンのクレーム（中身）を見てみましょう。

| クレーム | 確認ポイント |
|---|---|
| `iss` | SAML の Issuer と同じ realm の URL |
| `aud` | `portal-oidc`。SAML の Audience に相当 |
| `auth_time` | **Keycloak で実際にパスワードを入れた時刻**。`iat`（このトークンの発行時刻）より前になっているはず。SAML 版でログインした時刻と比べてみよう |
| `nonce` | ログイン開始時にポータルが作った値。トークンの使い回し（リプレイ攻撃）を防ぐ |

**トークン（JWT）の生データを見る** では、ID トークンを `.` で区切った「ヘッダー」「ペイロード」を確認できます。

![トークン](images/oidc-03-token.png)

## 7.5 考察課題（発展）

1. SAML 版の `debug.php` と OIDC 版の `token.php` を見比べ、同じ意味の項目を対応付けなさい
   （例：Issuer ⇔ iss、Audience ⇔ aud、NotOnOrAfter ⇔ exp）。
2. OIDC 版で `KEYCLOAK_CA_FILE` を空にして再起動し、ログインしてみなさい。何が起きるか、なぜかを説明しなさい。
3. JWT のペイロードは誰でも読めます。それでも「改ざん」できないのはなぜか説明しなさい。
4. Keycloak の Sessions 画面で、1 つのセッションに 3 つのクライアントが並ぶことを確認しなさい。
