# 3. realm とユーザーの準備

> 作業する場所：**ブラウザ（Keycloak 管理コンソール）**

## 3.1 realm `campus` を作る

realm は「ユーザーとアプリをまとめる区画」です。
**SSO できるのは同じ realm に属するアプリ同士だけ**です。
去年は realm 名を `zabbix` にしましたが、今年は Zabbix とポータルの両方が入るので `campus` にします。

1. 左メニューの **Manage realms** をクリックします。

   > Keycloak 26 では、realm の切り替え・作成は左上のドロップダウンではなく、この画面で行います。

   ![Manage realms](images/kc-02-admin-top.png)

2. **Create realm** をクリックします。

   ![Create realm ボタン](images/kc-03-manage-realms.png)

3. **Realm name** に `campus` と入力して **Create** をクリックします。

   ![realm 名の入力](images/kc-04-create-realm.png)

4. 左上が **campus（Current realm）** になったことを確認します。
   以降の作業は**必ず campus realm で**行います（master realm を変更しないこと）。

   ![realm 作成完了](images/kc-05-realm-created.png)

> **注意**：管理コンソールを開き直したときは、毎回 **Manage realms → campus** を選んでから作業してください。
> 左上に `master` と出ている状態で設定すると、別の realm を変更してしまいます。

## 3.2 role_list の設定（Single Role Attribute）

Keycloak は既定で、ユーザーのロール一覧を `Role` という属性に入れて送ります。
このとき、ロールの数だけ**同じ名前の属性**（`Role`）が繰り返されます。
Zabbix が使っている SAML ライブラリは、同じ名前の属性が複数あるとエラーになるため、1 つの属性にまとめます。

1. 左メニュー **Client scopes** を開き、検索欄に `role_list` と入力して Enter を押します。
   （一覧は 10 件ずつ表示され、`role_list` は 2 ページ目にあるため、検索したほうが早いです）
2. **role_list** をクリックします。

   ![role_list を検索](images/kc-10-client-scopes.png)

3. **Mappers** タブで **role list** をクリックします。

   ![role list マッパー](images/kc-11-role-list-mappers.png)

4. **Single Role Attribute** を **On** にして **Save** します。

   ![Single Role Attribute](images/kc-12-role-list-single.png)

## 3.3 テストユーザーを作る

1. 左メニュー **Users** → **Create new user** をクリックします。

   ![Users](images/kcu-01-users.png)

2. 次のように入力して **Create** をクリックします。

   | 項目 | 値 |
   |---|---|
   | Email verified | On |
   | Username | `testuser` |
   | Email | `testuser@example.com` |
   | First name | `Taro` |
   | Last name | `Test` |

   ![ユーザー作成](images/kcu-02-create-user.png)

3. **Credentials** タブ → **Set password** をクリックします。

   ![Credentials](images/kcu-03-credentials.png)

4. Password / Password confirmation に `password123`、**Temporary を Off** にして **Save** します。
   （Temporary が On だと、初回ログイン時にパスワード変更を求められます）

   ![パスワード設定](images/kcu-04-set-password.png)

5. 確認ダイアログで **Save password** をクリックします。

   ![確認](images/kcu-05-confirm.png)

> 去年は「Attributes タブで `zabbixuser` という属性を追加」していましたが、今年は不要です。
> Keycloak 24 以降は、事前に定義していない属性をユーザー画面で自由に追加できなくなったため、
> ユーザー名（`username`）そのものを Zabbix に渡す方式に変えました（4 章）。

## 3.4 IdP の証明書をコピーしておく

Zabbix とポータルは、Keycloak が付けた**電子署名**を検証するために Keycloak の証明書（公開鍵）を必要とします。

1. 左メニュー **Realm settings** → **Keys** タブを開きます。
2. Algorithm が **RS256** の行の **Certificate** をクリックします。

   ![Keys](images/kck-01-keys.png)

3. 表示された文字列（`MIIC` で始まる）を**すべて**コピーし、メモ帳などに保存しておきます。

   ![証明書](images/kck-02-certificate.png)

> **考えてみよう**：ここでコピーしたのは「公開鍵」を含む証明書です。
> これが他人に知られても問題ないのはなぜでしょう？　逆に、知られてはいけないものは何でしょう？
