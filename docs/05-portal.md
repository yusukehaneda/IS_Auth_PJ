# 5. キャンパスポータルを立てる

> 作業するサーバー：**Portal サーバー**（新規作成）とブラウザ

キャンパスポータルは、この実習用に作った小さな PHP アプリです。

- 自分ではパスワードを一切扱わず、Keycloak から届いたアサーションだけでログインさせます。
- ログイン後、**受け取った属性**と **SAML Response の中身（XML）**を表示します。
- Zabbix へのリンクがあり、SSO を体験できます。

SAML の処理には **onelogin/php-saml** というライブラリを使っています。
実は **Zabbix も内部で同じライブラリ**を使っています。つまり、ポータルと Zabbix は同じ仕組みで Keycloak とつながっています。

## 5.1 EC2 インスタンスの作成

| 項目 | 設定 |
|---|---|
| 名前 | `portal` |
| AMI | **Ubuntu Server 26.04 LTS** |
| インスタンスタイプ | `t3.small` |
| ストレージ | 20 GiB |
| セキュリティグループ | SSH（22）、HTTP（80）、HTTPS（443）、カスタム TCP 8443（7 章で使用） |

作成後、**Elastic IP** を割り当て、パブリック DNS 名を 0 章のメモ `<PORTAL_FQDN>` に書きます。

## 5.2 Docker のインストールとリポジトリ取得

2.2・2.3 と同じ手順です。

```bash
# 2.2 の Docker インストール手順を実行してから
cd ~
git clone https://github.com/yusukehaneda/IS_Auth_PJ.git
cd ~/IS_Auth_PJ/portal-saml
ls -a
```

## 5.3 アプリの構成を読む

```
portal-saml/
├── Dockerfile            php:8.4-apache に HTTPS と php-saml を追加
├── docker-compose.yml    80 / 443 番で公開。certs/ を Apache に渡す
├── .env.example          設定値のひな形
├── apache/portal.conf    Apache の設定（HTTP は HTTPS へリダイレクト）
└── src/
    ├── lib/saml.php      ★ SAML の設定（SP と IdP の情報）
    └── public/
        ├── index.php     トップページ
        ├── login.php     ログイン開始（AuthnRequest を作って Keycloak へ）
        ├── acs.php       ★ Keycloak からの SAML Response を検証してログイン
        ├── logout.php    ログアウト開始（LogoutRequest を Keycloak へ）
        ├── sls.php       ログアウトの要求・応答を受け取る
        ├── metadata.php  SP メタデータ（XML）
        └── debug.php     学習用：受け取った SAML Response を表示
```

`src/lib/saml.php` の要点：

```php
'sp' => [
    'entityId' => $sp,                                   // = Keycloak の Client ID
    'assertionConsumerService' => ['url' => $sp . '/acs.php', ...],
    'singleLogoutService'      => ['url' => $sp . '/sls.php', ...],
],
'idp' => [
    'entityId' => $realm,                                // https://<KEYCLOAK_FQDN>:8443/realms/campus
    'singleSignOnService' => ['url' => $realm . '/protocol/saml', ...],
    'x509cert' => env('KEYCLOAK_SAML_CERT'),             // 3.4 でコピーした証明書
],
'security' => [
    'wantAssertionsSigned' => true,                      // 署名の無いアサーションは拒否
],
```

Zabbix の SAML settings 画面（4.8）で入力した項目と、ほぼ同じ内容であることを確認してください。

## 5.4 証明書と設定ファイル

```bash
cd ~/IS_Auth_PJ/portal-saml
cp .env.example .env
vim .env
```

```ini
PORTAL_BASE_URL=https://<PORTAL_FQDN>
KEYCLOAK_REALM_URL=https://<KEYCLOAK_FQDN>:8443/realms/campus
KEYCLOAK_SAML_CERT=MIICmzCCAYMCBgGa...（3.4 でコピーした証明書。BEGIN/END 行なし・1 行で）
ZABBIX_URL=https://<ZABBIX_FQDN>/zabbix
OIDC_PORTAL_URL=
```

HTTPS 用の証明書を作ります（2.5 と同じ要領）。

```bash
mkdir -p certs
FQDN=$(grep ^PORTAL_BASE_URL .env | cut -d/ -f3)
echo $FQDN
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout certs/server.key -out certs/server.crt \
  -subj "/CN=${FQDN}" -addext "subjectAltName=DNS:${FQDN}"
chmod 644 certs/server.key
```

## 5.5 起動

```bash
sudo docker compose up -d --build
sudo docker compose ps        # STATUS が Up になっていること
```

初回はイメージのビルド（php-saml のダウンロードなど）があるため、1〜2 分かかります。

ブラウザで `https://<PORTAL_FQDN>/` を開き、トップページが出れば OK です。
**まだログインはできません**（Keycloak にポータルを登録していないため）。

![ポータルのトップ](images/app-01-top.png)

## 5.6 Keycloak：ポータル用クライアントを作る

4.1〜4.5 とほぼ同じ作業です。違うところだけ表にしています。

### Create client

| 項目 | 値 |
|---|---|
| Client type | **SAML** |
| Client ID | `https://<PORTAL_FQDN>` （末尾に `/` を付けない） |
| Name | `Campus Portal` |

![General settings](images/kcp-02-general.png)

| 項目 | 値 |
|---|---|
| Root URL | `https://<PORTAL_FQDN>` |
| Home URL | `https://<PORTAL_FQDN>` |
| Valid redirect URIs | `https://<PORTAL_FQDN>/*` |
| Master SAML Processing URL | `https://<PORTAL_FQDN>/acs.php` |

![Login settings](images/kcp-03-login-settings.png)

### Settings / Keys / Advanced（4.2〜4.4 と同じ）

- Settings：**Force POST binding → Off**、**Sign assertions → On**、Save
- Keys：**Client signature required → Off**（Yes）
- Advanced：**Logout Service Redirect Binding URL** = `https://<PORTAL_FQDN>/sls.php`、その欄の Save

![Signature](images/kcp-06-signature.png)

![Advanced](images/kcp-10-advanced-logout.png)

### マッパー

ポータルには、ユーザー名に加えて**氏名とメールアドレス**も渡します。

1. **Client scopes** タブ → **https://&lt;PORTAL_FQDN&gt;-dedicated** → **Configure a new mapper** → **User Property** で、
   4.5 と同じ `username` マッパーを作ります。
2. 続けて **Add mapper ▼** → **From predefined mappers** をクリックします。

   ![From predefined mappers](images/kcp-16-add-mapper-menu.png)

3. **X500 email**、**X500 givenName**、**X500 surname** の 3 つにチェックを入れて **Add** をクリックします。

   ![予約済みマッパー](images/kcp-17-predefined.png)

4. マッパーが 4 つになれば完了です。

   ![マッパー一覧](images/kcp-18-mappers-done.png)

> **X500 って何？**
> X.500 はディレクトリ（名簿）の国際規格です。X500 マッパーは、属性名に
> `urn:oid:2.5.4.42`（givenName = 名）のような**世界共通の番号（OID）**を使います。
> 大学間の認証連携（学認など）でも、このような標準の属性名が使われています。

## 5.7 ログインしてみる

1. `https://<PORTAL_FQDN>/` で **学内アカウントでログイン（SSO）** をクリックします。
2. Keycloak のログイン画面に移動します。画面上部に **CAMPUS**（realm 名）と表示されています。
   `testuser` / `password123` でサインインします。

   ![Keycloak ログイン画面](images/app-02-keycloak-login.png)

3. ポータルに戻り、「ようこそ、Taro Test さん」と表示されれば成功です。

   ![ログイン後](images/app-03-logged-in.png)

**受け取った属性**の表を見てみましょう。

| Name | FriendlyName | どこで設定した？ |
|---|---|---|
| `username` | username | 5.6 の User Property マッパー |
| `urn:oid:...` | surname / email / givenName | 5.6 の X500 マッパー |
| `Role` | | realm 既定の role_list（3.2 で 1 つにまとめた） |

Keycloak のマッパー設定が、そのままアプリに届く情報を決めていることがわかります。
