# 8. トラブルシューティング：コピペ集

[← コピペ集の目次](README.md)

## ログを見る

Keycloak（Keycloak サーバー）：

```bash
cd ~/IS_Auth_PJ/keycloak && sudo docker compose logs -f
```

ポータル SAML 版（Portal サーバー）：

```bash
cd ~/IS_Auth_PJ/portal-saml && sudo docker compose logs -f
```

ポータル OIDC 版（Portal サーバー）：

```bash
cd ~/IS_Auth_PJ/portal-oidc && sudo docker compose logs -f
```

Zabbix の Apache（Zabbix サーバー）：

```bash
sudo tail -f /var/log/apache2/error.log
```

## コンテナの状態を見る

```bash
sudo docker compose ps
```

## .env を直したあと（作り直して反映）

```bash
sudo docker compose up -d
```

## サーバーの時刻を確認

```bash
timedatectl
```
