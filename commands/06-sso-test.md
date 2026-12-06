# 6. SSO を体験する：コピペ集

[← コピペ集の目次](README.md)

## 6.1 SSO：ポータル → Zabbix

新しいシークレットウィンドウで開く URL：

```text
https://<PORTAL_FQDN>/
```

## 6.5 考察課題

### 課題 2：testuser2

Keycloak（campus realm）で作るユーザー：

| 項目 | 値 |
|---|---|
| Username | `testuser2` |
| Password | `password123`（Temporary は Off） |

### 課題 3：偽の IdP を見抜けるか

> 作業するサーバー：**Portal サーバー**

master realm の RS256 の Certificate をコピーしたら、ポータルの `.env` を編集します。

```bash
cd ~/IS_Auth_PJ/portal-saml
cp -p .env .env.bak
vim .env          # KEYCLOAK_SAML_CERT= の後ろを master realm の証明書に置き換える
sudo docker compose up -d
```

確認が終わったら元に戻します。

```bash
cd ~/IS_Auth_PJ/portal-saml
cp -p .env.bak .env
sudo docker compose up -d
```
