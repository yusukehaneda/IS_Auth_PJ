# 1. Zabbix の HTTPS 化：コピペ集

[← コピペ集の目次](README.md)

> 作業するサーバー：**Zabbix サーバー**

## 1.2 自己署名証明書の作成

`FQDN=` の行だけ、自分の `<ZABBIX_FQDN>` に置き換えてから実行します。

```bash
sudo apt install -y openssl
sudo mkdir -p /etc/apache2/ssl
sudo a2enmod ssl

FQDN=<ZABBIX_FQDN>

sudo openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout /etc/apache2/ssl/apache-selfsigned.key \
  -out /etc/apache2/ssl/apache-selfsigned.crt \
  -subj "/CN=${FQDN}" -addext "subjectAltName=DNS:${FQDN}"
```

## 1.3 Apache の SSL 設定

バックアップを取ってから編集します。

```bash
sudo cp -p /etc/apache2/sites-available/default-ssl.conf \
           /etc/apache2/sites-available/default-ssl.conf.bak
sudo vim /etc/apache2/sites-available/default-ssl.conf
```

編集する 3 か所（`ServerName` は `<VirtualHost _default_:443>` の直下に追加。`<ZABBIX_FQDN>` は置き換える）：

```apache
        ServerName <ZABBIX_FQDN>
```

```apache
        SSLCertificateFile      /etc/apache2/ssl/apache-selfsigned.crt
        SSLCertificateKeyFile   /etc/apache2/ssl/apache-selfsigned.key
```

差分の確認と有効化：

```bash
diff /etc/apache2/sites-available/default-ssl.conf.bak /etc/apache2/sites-available/default-ssl.conf
sudo apache2ctl configtest
sudo a2ensite default-ssl
sudo systemctl reload apache2
```

## 1.4 確認

ブラウザで開く URL：

```text
https://<ZABBIX_FQDN>/zabbix/
```
