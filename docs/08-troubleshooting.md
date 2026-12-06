# 8. トラブルシューティング

## ログの見方

| 対象 | コマンド |
|---|---|
| Keycloak | `cd ~/IS_Auth_PJ/keycloak && sudo docker compose logs -f` |
| ポータル（SAML） | `cd ~/IS_Auth_PJ/portal-saml && sudo docker compose logs -f` |
| Zabbix（Apache） | `sudo tail -f /var/log/apache2/error.log` |
| Keycloak のイベント | 管理コンソール **Realm settings → Events** で User events を保存する設定にし、**Events** 画面で確認 |

## Keycloak

| 症状 | 原因と対処 |
|---|---|
| `docker compose up` 後すぐにコンテナが止まる | `sudo docker compose logs` を確認。`certs/server.key` が読めない（`chmod 644` 忘れ）ことが多い |
| ブラウザで開けない | セキュリティグループで 8443 が開いているか。URL が `https://` で `:8443` 付きか |
| 管理コンソールで設定したのに反映されない | 左上の realm が **master** のまま設定していないか。**Manage realms → campus** を選び直す |
| 「Invalid parameter: redirect_uri」 | クライアントの **Valid redirect URIs** の書き間違い |
| 「Invalid requester」/「Client not found」 | SP が送ってきた entity ID と、Keycloak の **Client ID** が一致していない（末尾の `/`、`http` と `https`、ポート番号に注意） |

## Zabbix

| 症状 | 原因と対処 |
|---|---|
| `sp_certs_not_found_and_required` | SAML settings の Sign で **AuthN requests / Logout requests / Logout responses** にチェックが入っている → 外す（4.8） |
| `Invalid array settings: idp_cert_or_fingerprint_not_found_and_required` | `idp.crt` が無い・パスが違う・読めない（4.6） |
| `Signature validation failed` | `idp.crt` の中身が違う（別の realm の証明書、貼り付けミス）。`openssl x509 -in ... -noout -subject` で確認 |
| `Incorrect user name or password or account is temporarily blocked.` ＋ `You have been authorized via Single sign-on (SSO), but logging in to Zabbix failed.` | Keycloak での認証は成功したが、Zabbix に同じ名前のユーザー（`testuser`）がいない。または Username attribute（`username`）とマッパー名が一致していない |
| `Found an Attribute element with duplicated Name` | role_list の **Single Role Attribute** が Off（3.2） |
| ログアウトしたら Zabbix にエラー画面が出る | Keycloak の Zabbix クライアントで **Force POST binding** が On。Off にする（4.2）。Advanced の Logout Service Redirect Binding URL も確認（4.4） |

## キャンパスポータル

ポータルは SAML の検証に失敗すると、エラー内容を画面に表示します。

| 表示されるエラー | 原因と対処 |
|---|---|
| `invalid_response` ＋ 理由 `Signature validation failed. SAML Response rejected` | `.env` の `KEYCLOAK_SAML_CERT` が別の証明書（master realm の証明書、別の受講者の Keycloak のものなど） |
| `exception: ...`（DateTime や ASN1 などの難しいメッセージ） | `KEYCLOAK_SAML_CERT` が証明書として読めない。コピー漏れ・BEGIN/END 行の混入・途中の改行がないか |
| `The response was received at ... instead of ...` | `PORTAL_BASE_URL` と実際にアクセスした URL が違う（`http`/`https`、末尾の `/`） |
| `Invalid audience` | Keycloak の Client ID と `PORTAL_BASE_URL` が一致していない |
| `Could not validate timestamp: expired` | サーバーの時刻ずれ。`timedatectl` で NTP 同期を確認 |
| `.env` を直したのに変わらない | `.env` の変更は `sudo docker compose up -d` で**コンテナを作り直す**と反映される（`restart` では反映されない） |

## OIDC 版ポータル（発展）

| 表示されるエラー | 原因と対処 |
|---|---|
| `Curl error: (60) SSL certificate problem: self-signed certificate`（ログインボタンを押した直後） | ポータルが Keycloak の証明書を信頼できていない。`keycloak-ca/keycloak.crt` が無い・別のサーバーの証明書・`.env` の `KEYCLOAK_CA_FILE` が空（7.3） |
| `Invalid client or Invalid client credentials` | `OIDC_CLIENT_SECRET` が違う |
| Keycloak で「Invalid parameter: redirect_uri」 | Valid redirect URIs が `https://<PORTAL_FQDN>:8443/callback.php` になっているか |

## Learner Lab を再開したら

- Elastic IP を付けていれば、DNS 名は変わりません。
- コンテナは `restart: unless-stopped` なので、EC2 の起動とともに自動で立ち上がります。
  `sudo docker compose ps` で確認してください。
- Elastic IP を付け忘れて DNS 名が変わった場合は、**証明書・.env・Keycloak のクライアント設定・Zabbix の設定**をすべて作り直す必要があります。
