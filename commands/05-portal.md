# 5. キャンパスポータルを立てる：コピペ集

[← コピペ集の目次](README.md)

> 作業するサーバー：**Portal サーバー**

## 5.2 Docker のインストールとリポジトリ取得

先に [2.2 の Docker インストール](02-keycloak-server.md#22-docker-のインストール) を実行してから：

```bash
cd ~
git clone https://github.com/yusukehaneda/IS_Auth_PJ.git
cd ~/IS_Auth_PJ/portal-saml
ls -a
```

## 5.3 アプリの構成を読む

SAML の設定ファイル：[portal-saml/src/lib/saml.php](../portal-saml/src/lib/saml.php)

```bash
cat ~/IS_Auth_PJ/portal-saml/src/lib/saml.php
```

## 5.4 証明書と設定ファイル

```bash
cd ~/IS_Auth_PJ/portal-saml
cp .env.example .env
vim .env
```

`.env` の中身（`<...>` を置き換え、`KEYCLOAK_SAML_CERT=` の後ろに 3.4 の証明書を**1 行で**貼る。BEGIN/END の行は入れない）：

```ini
PORTAL_BASE_URL=https://<PORTAL_FQDN>
KEYCLOAK_REALM_URL=https://<KEYCLOAK_FQDN>:8443/realms/campus
KEYCLOAK_SAML_CERT=ここに証明書を貼り付け
ZABBIX_URL=https://<ZABBIX_FQDN>/zabbix
OIDC_PORTAL_URL=
```

HTTPS 用の証明書：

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
sudo docker compose ps
```

ブラウザで開く URL：

```text
https://<PORTAL_FQDN>/
```

## 5.6 Keycloak：ポータル用クライアントを作る

**General settings**（Client type は **SAML**）

| 項目 | 値 |
|---|---|
| Client ID | `https://<PORTAL_FQDN>`（末尾に `/` を付けない） |
| Name | `Campus Portal` |

**Login settings**

| 項目 | 値 |
|---|---|
| Root URL | `https://<PORTAL_FQDN>` |
| Home URL | `https://<PORTAL_FQDN>` |
| Valid redirect URIs | `https://<PORTAL_FQDN>/*` |
| Master SAML Processing URL | `https://<PORTAL_FQDN>/acs.php` |

**マッパー（User Property）** … 4.4 と同じ

| 項目 | 値 |
|---|---|
| Name / Property / Friendly Name / SAML Attribute Name | すべて `username` |

**From predefined mappers** で選ぶもの：`X500 email`、`X500 givenName`、`X500 surname`
