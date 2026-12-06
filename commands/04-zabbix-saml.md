# 4. Zabbix を SAML でつなぐ：コピペ集

[← コピペ集の目次](README.md)

`<ZABBIX_FQDN>` `<KEYCLOAK_FQDN>` は自分の値に置き換えてから貼り付けます。

## 4.1 Keycloak：Zabbix 用クライアントを作る

**General settings**（Client type は **SAML**）

| 項目 | 値 |
|---|---|
| Client ID | `https://<ZABBIX_FQDN>/zabbix` |
| Name | `Zabbix` |

**Login settings**

| 項目 | 値 |
|---|---|
| Root URL | `https://<ZABBIX_FQDN>/zabbix` |
| Home URL | `https://<ZABBIX_FQDN>/zabbix` |
| Valid redirect URIs | `https://<ZABBIX_FQDN>/zabbix/*` |
| Master SAML Processing URL | `https://<ZABBIX_FQDN>/zabbix/index_sso.php?acs` |

## 4.4 Keycloak：ユーザー名を渡すマッパー（User Property）

| 項目 | 値 |
|---|---|
| Name | `username` |
| Property | `username` |
| Friendly Name | `username` |
| SAML Attribute Name | `username` |

## 4.5 Zabbix サーバー：IdP 証明書を置く

> 作業するサーバー：**Zabbix サーバー**

```bash
sudo vim /usr/share/zabbix/ui/conf/certs/idp.crt
```

ファイルの中身（真ん中の行を 3.4 でコピーした証明書に置き換える）：

```text
-----BEGIN CERTIFICATE-----
ここに 3.4 でコピーした証明書（MIIC で始まる文字列）を貼り付け
-----END CERTIFICATE-----
```

権限の設定と確認：

```bash
sudo chown www-data:www-data /usr/share/zabbix/ui/conf/certs/idp.crt
sudo chmod 644 /usr/share/zabbix/ui/conf/certs/idp.crt
openssl x509 -in /usr/share/zabbix/ui/conf/certs/idp.crt -noout -subject -enddate
```

## 4.6 Zabbix：ユーザーを作る

| 項目 | 値 |
|---|---|
| Username | `testuser` |
| Role（Permissions タブ） | `User role` |

## 4.7 Zabbix：SAML 設定

| 項目 | 値 |
|---|---|
| IdP entity ID | `https://<KEYCLOAK_FQDN>:8443/realms/campus` |
| SSO service URL | `https://<KEYCLOAK_FQDN>:8443/realms/campus/protocol/saml` |
| Username attribute | `username` |
| SP entity ID | `https://<ZABBIX_FQDN>/zabbix` |
| SLO service URL | 空のまま |
| SP name ID format | `urn:oasis:names:tc:SAML:1.1:nameid-format:unspecified` |

Sign のチェック：**Messages / Assertions は残す**、**AuthN requests / Logout requests / Logout responses は外す**。

## 4.8 動作確認

シークレットウィンドウで開く URL：

```text
https://<ZABBIX_FQDN>/zabbix/
```
