# コピペ集

手順書で「GitHub の ○.○ を開く」と指示されたら、ここから該当する章を開いてください。
見出しの番号（例: **2.5**）は手順書の節番号と同じです。

| 章 | ページ |
|---|---|
| 0. はじめに | [00-overview.md](00-overview.md) |
| 1. Zabbix の HTTPS 化 | [01-zabbix-https.md](01-zabbix-https.md) |
| 2. Keycloak サーバーの構築 | [02-keycloak-server.md](02-keycloak-server.md) |
| 3. realm とユーザーの準備 | [03-keycloak-realm.md](03-keycloak-realm.md) |
| 4. Zabbix を SAML でつなぐ | [04-zabbix-saml.md](04-zabbix-saml.md) |
| 5. キャンパスポータルを立てる | [05-portal.md](05-portal.md) |
| 6. SSO を体験する | [06-sso-test.md](06-sso-test.md) |
| 7. 発展：OIDC 版ポータル | [07-advanced-oidc.md](07-advanced-oidc.md) |
| 8. トラブルシューティング | [08-troubleshooting.md](08-troubleshooting.md) |

## 使い方

- コードの枠の右上にある **コピーボタン** を押すとコピーできます。
- `<ZABBIX_FQDN>` `<KEYCLOAK_FQDN>` `<PORTAL_FQDN>` は**自分の値に置き換えて**から使います
  （[0 章](00-overview.md) のメモ参照）。
- `<` `>` も消してください。例: `<ZABBIX_FQDN>` → `ec2-54-0-0-1.compute-1.amazonaws.com`
