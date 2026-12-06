# 4. Zabbix を SAML でつなぐ

> 作業する場所：**ブラウザ（Keycloak 管理コンソール・Zabbix）**と **Zabbix サーバー**

SAML でつなぐには、**両側に相手の情報を登録**する必要があります。

| 登録する場所 | 登録する内容 |
|---|---|
| Keycloak（IdP）側 | 「Zabbix という SP がいる。アサーションはこの URL に送る」（クライアント） |
| Zabbix（SP）側 | 「Keycloak という IdP がいる。署名はこの証明書で確かめる」 |

## 4.1 Keycloak：Zabbix 用クライアントを作る

1. 左メニュー **Clients** → **Create client** をクリックします。

   ![Clients](images/kcz-01-clients.png)

2. **General settings** を入力して **Next** をクリックします。

   | 項目 | 値 | 説明 |
   |---|---|---|
   | Client type | **SAML** | 既定は OpenID Connect なので必ず変更する |
   | Client ID | `https://<ZABBIX_FQDN>/zabbix` | **SP entity ID**。Zabbix 側の設定と 1 文字でも違うと失敗する |
   | Name | `Zabbix` | 画面表示用の名前 |

   ![General settings](images/kcz-02-general.png)

3. **Login settings** を入力して **Save** をクリックします。

   | 項目 | 値 |
   |---|---|
   | Root URL | `https://<ZABBIX_FQDN>/zabbix` |
   | Home URL | `https://<ZABBIX_FQDN>/zabbix` |
   | Valid redirect URIs | `https://<ZABBIX_FQDN>/zabbix/*` |
   | Master SAML Processing URL | `https://<ZABBIX_FQDN>/zabbix/index_sso.php?acs` |

   **Master SAML Processing URL** は、Keycloak がアサーションを送り届ける Zabbix の受付窓口
   （ACS：Assertion Consumer Service）です。

   ![Login settings](images/kcz-03-login-settings.png)

## 4.2 Keycloak：Zabbix 用クライアントの詳細設定

保存すると、クライアントの詳細画面（Settings タブ）になります。下へスクロールして設定します。

### SAML capabilities

| 項目 | 値 | 説明 |
|---|---|---|
| Name ID format | `username`（既定のまま） | アサーションの「主語」（NameID）にユーザー名を入れる |
| **Force POST binding** | **Off** に変更 | 下のコラム参照 |
| Include AuthnStatement | On（既定のまま） | |

![SAML capabilities](images/kcz-05-saml-capabilities.png)

> **コラム：Force POST binding を Off にする理由**
> On にすると Keycloak はすべての応答を POST で送ります。すると**ログアウト完了の応答**まで
> ACS（ログイン用の窓口 `?acs`）に POST され、Zabbix 側でエラーになります。
> Off にすると、Keycloak は「相手から来た要求と同じ方式」で応答します。
> Zabbix はログイン要求で「POST で返して」と指定してくるので、**ログインは今まで通り POST** で届き、
> ログアウトはリダイレクトで 4.4 の URL に届くようになります。（去年の資料は On でした）

### Signature and Encryption

| 項目 | 値 | 説明 |
|---|---|---|
| Sign documents | On（既定のまま） | SAML Response 全体に署名する |
| **Sign assertions** | **On** に変更 | アサーション（ユーザー情報の部分）にも署名する |

![Signature and Encryption](images/kcz-06-signature.png)

### Logout settings

**Front channel logout** が On（既定）であることを確認し、ページ下部の **Save** をクリックします。

![Logout settings と Save](images/kcz-07-logout-save.png)

## 4.3 Keycloak：Keys タブ

**Keys** タブを開き、**Client signature required** を **Off** にします。
確認ダイアログが出たら **Yes** をクリックします。

![確認ダイアログ](images/kcz-08-keys-confirm.png)

![Client signature required Off](images/kcz-09-keys.png)

> On のままだと、Keycloak は「Zabbix から来る要求にも Zabbix の署名が必要」と判断します。
> 今回は Zabbix 側に署名用の鍵を用意しないので Off にします。

## 4.4 Keycloak：Advanced タブ（シングルログアウト用）

**Advanced** タブの **Fine Grain SAML Endpoint Configuration** で、次を入力してその欄の **Save** をクリックします。

| 項目 | 値 |
|---|---|
| Logout Service Redirect Binding URL | `https://<ZABBIX_FQDN>/zabbix/index_sso.php?sls` |

![Advanced](images/kcz-10-advanced-logout.png)

> 他のアプリでログアウトしたとき、Keycloak はこの URL に「Zabbix もログアウトして」という要求を送ります。

## 4.5 Keycloak：ユーザー名を渡すマッパー

アサーションに `username` という名前でユーザー名を入れます。Zabbix はこの値で Zabbix 内のユーザーを探します。

1. **Client scopes** タブ → **https://&lt;ZABBIX_FQDN&gt;/zabbix-dedicated** をクリックします。

   ![dedicated scope](images/kcz-11-client-scopes.png)

2. **Configure a new mapper** をクリックします。

   ![Configure a new mapper](images/kcz-12-no-mappers.png)

3. 一覧から **User Property** を選びます。

   ![User Property](images/kcz-13-mapper-type.png)

4. 次のように入力して **Save** をクリックします。

   | 項目 | 値 |
   |---|---|
   | Name | `username` |
   | Property | `username` |
   | Friendly Name | `username` |
   | SAML Attribute Name | `username` |

   ![マッパーの設定](images/kcz-14-mapper-username.png)

5. マッパー一覧に `username` が表示されれば完了です。

   ![マッパー一覧](images/kcz-15-mappers-done.png)

## 4.6 Zabbix サーバー：IdP 証明書を置く

> 作業するサーバー：**Zabbix サーバー**（SSH）

3.4 でコピーした証明書を、`BEGIN` / `END` の行で挟んでファイルに保存します。

```bash
sudo vim /usr/share/zabbix/ui/conf/certs/idp.crt
```

```text
-----BEGIN CERTIFICATE-----
MIICmzCCAYMCBgGa...（3.4 でコピーした文字列をそのまま貼り付け）...
-----END CERTIFICATE-----
```

```bash
sudo chown www-data:www-data /usr/share/zabbix/ui/conf/certs/idp.crt
sudo chmod 644 /usr/share/zabbix/ui/conf/certs/idp.crt
openssl x509 -in /usr/share/zabbix/ui/conf/certs/idp.crt -noout -subject -enddate
```

最後のコマンドで `subject=CN = campus` と有効期限が表示されれば、正しく貼り付けられています。
エラーになる場合は、貼り付けた文字列の欠けや余分な空白を確認してください。

## 4.7 Zabbix：ユーザーを作る

SAML で認証されても、**Zabbix 側に同じ名前のユーザーがいなければログインできません**。
（「誰か」を確かめる**認証**は Keycloak、「何をしてよいか」を決める**認可**は Zabbix、という役割分担です）

1. Zabbix に `Admin` でログインし、**Users → Users** の **Create user** をクリックします。

   ![Users](images/zbx-01-users.png)

2. **Username** に `testuser`、パスワードは何でも構いません（Zabbix 内のローカルパスワード。SAML では使いません）。

   ![User](images/zbx-02-user-form.png)

3. **Permissions** タブで **Role** に `User role` を選び、**Add** をクリックします。

   ![Permissions](images/zbx-03-user-role.png)

## 4.8 Zabbix：SAML 設定

**Users → Authentication** の **SAML settings** タブを開き、次のように設定して **Update** をクリックします。

| 項目 | 値 |
|---|---|
| Enable SAML authentication | チェック |
| IdP entity ID | `https://<KEYCLOAK_FQDN>:8443/realms/campus` |
| SSO service URL | `https://<KEYCLOAK_FQDN>:8443/realms/campus/protocol/saml` |
| SLO service URL | `https://<KEYCLOAK_FQDN>:8443/realms/campus/protocol/saml` |
| Username attribute | `username` |
| SP entity ID | `https://<ZABBIX_FQDN>/zabbix` |
| SP name ID format | `urn:oasis:names:tc:SAML:1.1:nameid-format:unspecified` |
| Sign：Messages / Assertions | **チェックのまま** |
| Sign：AuthN requests / Logout requests / Logout responses | **チェックを外す** |

![SAML settings](images/zbx-05-saml-settings.png)

> **重要：Sign のチェックに注意**
> Zabbix 7.4 では、SAML を有効にすると Sign の 5 項目が**すべてチェックされた状態**になります。
>
> - **Messages / Assertions** … 「Keycloak から届いたものに署名が付いているか確かめる」設定。
>   なりすまし防止のため**必ず残します**。
> - **AuthN requests / Logout requests / Logout responses** … 「Zabbix が自分で署名して送る」設定。
>   Zabbix 用の秘密鍵・証明書（sp.key / sp.crt）が必要になり、用意していないと
>   `sp_certs_not_found_and_required` エラーでログインできません。今回は外します。

## 4.9 動作確認（Zabbix 単体）

1. ブラウザの**シークレットウィンドウ**で `https://<ZABBIX_FQDN>/zabbix/` を開きます。
2. **Sign in with Single Sign-On (SAML)** をクリックします。

   ![SSO リンク](images/zbx-07-login-sso.png)

3. Keycloak のログイン画面になるので、`testuser` / `password123` でサインインします。
4. Zabbix のダッシュボードが表示されれば成功です。

ここまでは去年と同じ到達点です。次の章でサービスをもう 1 つ増やします。
