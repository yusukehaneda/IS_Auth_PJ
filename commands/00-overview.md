# 0. はじめに：コピペ集

[← コピペ集の目次](README.md)

## 0.5 自分の環境のメモ

手順書・コピペ集では、次のプレースホルダーを使います。最初に自分の値をメモしておきましょう。

| プレースホルダー | 意味 | 自分の値 |
|---|---|---|
| `<ZABBIX_FQDN>` | Zabbix サーバーのパブリック DNS 名 | |
| `<KEYCLOAK_FQDN>` | Keycloak サーバーのパブリック DNS 名 | |
| `<PORTAL_FQDN>` | Portal サーバーのパブリック DNS 名 | |

設定で使う値：

| 項目 | 値 |
|---|---|
| Keycloak 管理者 | `admin` / `admin` |
| realm 名 | `campus` |
| テストユーザー | `testuser` / `password123` |
| Zabbix の SP entity ID（= Keycloak の Client ID） | `https://<ZABBIX_FQDN>/zabbix` |
| ポータルの SP entity ID（= Keycloak の Client ID） | `https://<PORTAL_FQDN>` |
| IdP entity ID | `https://<KEYCLOAK_FQDN>:8443/realms/campus` |

### 自分のサーバーのパブリック DNS 名を調べる

EC2 にログインした状態で実行すると、そのサーバー自身のパブリック DNS 名が表示されます。

```bash
TOKEN=$(curl -sX PUT http://169.254.169.254/latest/api/token -H "X-aws-ec2-metadata-token-ttl-seconds: 300")
curl -s -H "X-aws-ec2-metadata-token: $TOKEN" http://169.254.169.254/latest/meta-data/public-hostname; echo
```
