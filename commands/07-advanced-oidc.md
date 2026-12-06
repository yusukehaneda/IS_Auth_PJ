# 7. 発展：OIDC 版ポータル：コピペ集

[← コピペ集の目次](README.md)

## 7.2 Keycloak：OIDC クライアントを作る

**General settings**（Client type は **OpenID Connect**）

| 項目 | 値 |
|---|---|
| Client ID | `portal-oidc` |
| Name | `Campus Portal (OIDC)` |

**Capability config**：Client authentication を **On**

**Login settings**

| 項目 | 値 |
|---|---|
| Root URL | `https://<PORTAL_FQDN>:8443` |
| Home URL | `https://<PORTAL_FQDN>:8443` |
| Valid redirect URIs | `https://<PORTAL_FQDN>:8443/callback.php` |
| Valid post logout redirect URIs | `https://<PORTAL_FQDN>:8443/*` |

## 7.3 Portal サーバー：設定と起動

> 作業するサーバー：**Portal サーバー**

```bash
cd ~/IS_Auth_PJ/portal-oidc
cp .env.example .env
vim .env
```

`.env` の中身（`<...>` を置き換え、`OIDC_CLIENT_SECRET=` の後ろに 7.2 の Client Secret を貼る）：

```ini
PORTAL_BASE_URL=https://<PORTAL_FQDN>:8443
KEYCLOAK_REALM_URL=https://<KEYCLOAK_FQDN>:8443/realms/campus
OIDC_CLIENT_ID=portal-oidc
OIDC_CLIENT_SECRET=ここにClient secretを貼り付け
KEYCLOAK_CA_FILE=/etc/keycloak-ca/keycloak.crt
ZABBIX_URL=https://<ZABBIX_FQDN>/zabbix
SAML_PORTAL_URL=https://<PORTAL_FQDN>
```

HTTPS 用の証明書（SAML 版と同じものを使う）：

```bash
mkdir -p certs
cp ../portal-saml/certs/server.* certs/
```

Keycloak の HTTPS 証明書を取得（`KC=` の行を置き換える）：

```bash
mkdir -p keycloak-ca
KC=<KEYCLOAK_FQDN>
openssl s_client -connect ${KC}:8443 -servername ${KC} </dev/null 2>/dev/null \
  | openssl x509 > keycloak-ca/keycloak.crt
openssl x509 -in keycloak-ca/keycloak.crt -noout -subject
```

起動：

```bash
sudo docker compose up -d --build
```

SAML 版ポータルに OIDC 版へのリンクを表示させる：

```bash
cd ~/IS_Auth_PJ/portal-saml
vim .env
sudo docker compose up -d
```

`.env` で書き換える行：

```ini
OIDC_PORTAL_URL=https://<PORTAL_FQDN>:8443
```

## 7.4 3 つのサービスで SSO

新しいシークレットウィンドウで開く URL：

```text
https://<PORTAL_FQDN>/
```
