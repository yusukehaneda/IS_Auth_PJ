# 1. Zabbix の HTTPS 化

> 作業するサーバー：**Zabbix サーバー**（別の授業で構築したもの）

SAML ではログイン情報（アサーション）がブラウザを経由して運ばれます。
盗聴や改ざんを防ぐため、SP も IdP も **HTTPS** にするのが基本です。
今回は練習用に**自己署名証明書**を使います。

## 1.1 準備（AWS コンソール）

1. Zabbix サーバーに **Elastic IP** を割り当てる（まだの場合）。
2. セキュリティグループのインバウンドに **HTTPS（443）** を追加する。
3. 割り当て後のパブリック DNS 名を、0 章のメモ `<ZABBIX_FQDN>` に書いておく。

## 1.2 自己署名証明書の作成

```bash
sudo apt install -y openssl
sudo mkdir -p /etc/apache2/ssl
sudo a2enmod ssl

FQDN=<ZABBIX_FQDN>      # ← 自分の値に置き換える（例: ec2-203-0-113-20.compute-1.amazonaws.com）

sudo openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout /etc/apache2/ssl/apache-selfsigned.key \
  -out /etc/apache2/ssl/apache-selfsigned.crt \
  -subj "/CN=${FQDN}" -addext "subjectAltName=DNS:${FQDN}"
```

| オプション | 意味 |
|---|---|
| `-x509` | 証明書署名要求（CSR）ではなく、自己署名証明書を直接作る |
| `-nodes` | 秘密鍵をパスフレーズで暗号化しない（Apache 起動時に入力不要にするため） |
| `-days 365` | 有効期限 1 年 |
| `-subj "/CN=..."` | 去年は対話形式で入力した項目を 1 行で指定 |
| `-addext "subjectAltName=..."` | 最近のブラウザやライブラリはホスト名を **SAN** で確認するので付けておく |

## 1.3 Apache の SSL 設定

```bash
sudo cp -p /etc/apache2/sites-available/default-ssl.conf \
           /etc/apache2/sites-available/default-ssl.conf.bak
sudo vim /etc/apache2/sites-available/default-ssl.conf
```

次の 3 か所を編集します（`ServerName` は `<VirtualHost _default_:443>` の直下に追加）。

```apache
<VirtualHost _default_:443>
        ServerName <ZABBIX_FQDN>
        ...
        SSLCertificateFile      /etc/apache2/ssl/apache-selfsigned.crt
        SSLCertificateKeyFile   /etc/apache2/ssl/apache-selfsigned.key
```

差分を確認して、サイトを有効化します。

```bash
diff /etc/apache2/sites-available/default-ssl.conf.bak /etc/apache2/sites-available/default-ssl.conf
sudo apache2ctl configtest          # 「Syntax OK」が出ること
sudo a2ensite default-ssl
sudo systemctl reload apache2
```

## 1.4 確認

ブラウザで `https://<ZABBIX_FQDN>/zabbix/` を開きます。

- 「この接続ではプライバシーが保護されません」と出るのは**自己署名証明書だから**です。
  「詳細設定」→「（安全ではありません）にアクセスする」で進みます。
- Zabbix のログイン画面が出れば OK です。

> **考えてみよう**：ブラウザが警告を出すのはなぜでしょう？
> 「暗号化されていない」からではありません。通信は暗号化されています。
> 警告の理由は「**この証明書を発行したのが誰か、ブラウザが信頼する認証局（CA）で確認できない**」ことです。
