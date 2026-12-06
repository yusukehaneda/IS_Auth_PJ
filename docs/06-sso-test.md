# 6. SSO を体験する

> 作業する場所：**ブラウザ**

ここがこの実習の本題です。**新しいシークレットウィンドウ**で始めてください
（前の章のログイン状態が残っていると、違いがわかりにくくなります）。

## 6.1 SSO：ポータル → Zabbix

1. `https://<PORTAL_FQDN>/` を開き、**学内アカウントでログイン（SSO）** → Keycloak で `testuser` / `password123`。
   **パスワードを入力するのはここだけです。**
2. ポータルの「SSO で使えるサービス」にある **Zabbix** をクリックします。

   ![ポータルから Zabbix へ](images/sso-01-portal.png)

3. 新しいタブで Zabbix が開き、**ログイン画面を経由せずに**ダッシュボードが表示されます。

   ![Zabbix にパスワードなしでログイン](images/sso-02-zabbix-no-password.png)

### 何が起きたのか

```
Zabbix の index_sso.php を開く
  → Zabbix「ログインしていないので Keycloak に AuthnRequest を送る」
  → Keycloak「このブラウザは（ポータルのときに）認証済み。セッションがある」
        ★ ログイン画面を出さずに、Zabbix 宛てのアサーションを発行
  → Zabbix「署名を確認。username = testuser。Zabbix の testuser でログイン」
```

Keycloak がブラウザを覚えているのは、ポータルでログインしたときに Keycloak が
自分のドメイン（`<KEYCLOAK_FQDN>`）に **Cookie（KEYCLOAK_IDENTITY など）** を発行したからです。

## 6.2 Keycloak のセッションを見る

Keycloak 管理コンソールで **Manage realms → campus → Sessions** を開きます。

![Keycloak のセッション](images/sso-03-kc-sessions.png)

**1 つのセッション**の Clients 欄に、**ポータルと Zabbix の 2 つ**が並んでいます。
「1 回の認証（1 セッション）で 2 つのサービスを使っている」ことが、IdP 側からも確認できます。

## 6.3 SAML Response の中身を見る

ポータルのトップにある **SAML Response の中身（XML）を見る** をクリックします。

![SAML Response](images/app-04-debug.png)

| 確認する箇所 | 意味 |
|---|---|
| 発行者（Issuer） | Keycloak の realm。SP はこれが登録済みの IdP か確認する |
| 宛先（Destination）・受け取り先（Audience） | このアサーションが**ポータル宛て**であること。Zabbix 宛てのものを使い回せない |
| 有効期限（NotOnOrAfter） | 数分で失効する。盗まれても長くは使えない |
| Response / Assertion への署名 | `<ds:Signature>`。改ざんされていないことの証明 |

> **SAML-tracer で観察する（任意）**
> Chrome 拡張「SAML-tracer」を開いた状態でポータルにログインすると、
> ブラウザが運んだ `SAMLRequest` / `SAMLResponse` をそのまま見ることができます。
> （シークレットウィンドウでは拡張機能が動かないので、拡張機能を許可するか通常ウィンドウで行う）

## 6.4 シングルログアウト（SLO）

1. ポータル右上の **ログアウト** をクリックします。
   「ログアウトしました（Keycloak のセッションも終了）」と表示されます。

   ![ポータルでログアウト](images/slo-01-portal-logged-out.png)

2. Zabbix のタブに戻り、画面を再読み込みします。**Zabbix からもログアウトされています。**

   ![Zabbix もログアウト](images/slo-02-zabbix-after.png)

### 何が起きたのか

```
ポータル：自分のセッションを消して、Keycloak に LogoutRequest
  → Keycloak：SSO セッションを終了。同じセッションを使っていた Zabbix に
              LogoutRequest を送る（4.4 で設定した ...index_sso.php?sls へ）
  → Zabbix：自分のセッションを消して、Keycloak に LogoutResponse
  → Keycloak：ポータルに LogoutResponse（5.6 で設定した .../sls.php へ）
```

逆に、Zabbix の **Sign out** から試すと、ポータルにも
「他のアプリでのログアウトを受けて、ログアウトしました」と表示されます。

## 6.5 考察課題

次の問いについて、実際に試したり設定を見直したりしながら答えをまとめましょう。

1. **6.1 で Zabbix がパスワードを聞かなかったのはなぜか。** 「Cookie」「セッション」という言葉を使って説明しなさい。
2. Keycloak で **testuser2** を作り（パスワードも設定）、ポータルと Zabbix にログインしてみなさい。
   ポータルには入れるのに Zabbix には入れない
   （Zabbix に「You have been authorized via Single sign-on (SSO), but logging in to Zabbix failed.」と表示される）。
   その理由を「**認証**」と「**認可**」の違いから説明しなさい。
3. **偽の IdP を見抜けるか**試します。Keycloak 管理コンソールで realm を **master** に切り替え、
   **Realm settings → Keys** の RS256 の **Certificate** をコピーします。
   ポータルの `.env` の `KEYCLOAK_SAML_CERT` をその値に書き換えて `sudo docker compose up -d` で作り直し、ログインしてみなさい。
   何が起き（`Signature validation failed`）、なぜそうなるのか説明しなさい。（確認後は元に戻し、もう一度 `up -d`）
   > 証明書の文字を適当に 1 文字変えるだけだと、変えた場所によっては「証明書として読めない」という別のエラーになります。
   > 別の realm の正しい証明書を使うと、「形式は正しいが、**署名した鍵が違う**」状態を作れます。
4. SSO を導入すると、利用者・管理者にとってどんな**メリット**があるか。
   逆に、IdP が止まったり、パスワードが盗まれたりしたときの**リスク**は何か。
   リスクを減らす方法（多要素認証など）も調べなさい。
5. 去年の構成（SP が Zabbix だけ）と比べて、SSO の効果が「見える」ようになったのはなぜか。
