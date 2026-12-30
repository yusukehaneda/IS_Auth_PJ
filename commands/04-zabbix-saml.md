# 4. Zabbix を SAML でつなぐ：コピペ集

[← コピペ集の目次](README.md)

この章で入力するのは、ほとんどが短い単語や URL なので、4.5 以外は手順書を見ながら進めてください。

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
