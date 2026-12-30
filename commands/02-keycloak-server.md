# 2. Keycloak サーバーの構築：コピペ集

[← コピペ集の目次](README.md)

> 作業するサーバー：**Keycloak サーバー**

## 2.2 Docker のインストール

まとめてコピーして実行できます。

```bash
sudo apt update
sudo apt install -y ca-certificates curl git
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc

sudo tee /etc/apt/sources.list.d/docker.sources <<EOF
Types: deb
URIs: https://download.docker.com/linux/ubuntu
Suites: $(. /etc/os-release && echo "${UBUNTU_CODENAME}")
Components: stable
Signed-By: /etc/apt/keyrings/docker.asc
EOF

sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
```

確認：

```bash
sudo docker --version
sudo docker compose version
```

## 2.3 教材リポジトリの取得

```bash
cd ~
git clone https://github.com/yusukehaneda/IS_Auth_PJ.git
cd ~/IS_Auth_PJ/keycloak
ls -a
```

## 2.4 設定ファイル（.env）の作成

```bash
cp .env.example .env
vim .env
```

`.env` の中身（`<KEYCLOAK_FQDN>` を置き換える）：

```ini
KEYCLOAK_FQDN=<KEYCLOAK_FQDN>
```

## 2.5 HTTPS 用の証明書を作る

```bash
cd ~/IS_Auth_PJ/keycloak
mkdir -p certs
FQDN=$(grep ^KEYCLOAK_FQDN .env | cut -d= -f2)
echo $FQDN

openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout certs/server.key -out certs/server.crt \
  -subj "/CN=${FQDN}" -addext "subjectAltName=DNS:${FQDN}"

chmod 644 certs/server.key
ls -l certs/
```

## 2.6 docker-compose.yml を読む

ファイルはこちら：[keycloak/docker-compose.yml](../keycloak/docker-compose.yml)

```bash
cat ~/IS_Auth_PJ/keycloak/docker-compose.yml
```

## 2.7 起動

```bash
sudo docker compose up -d
sudo docker compose logs -f
```

### 起動に失敗したとき（ログに `Killed` / `exited with code 137` が出る）

メモリ不足です。その後に `java.io.EOFException` が繰り返し出ることもありますが、原因は同じです。
インスタンスタイプが `t3.medium` 未満のときに起きやすいので、スワップ（2GB）を追加してから**コンテナを作り直します**。

`Ctrl + C` でログ表示を抜けてから、まとめてコピーして実行できます。

```bash
# スワップを 2GB 追加
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
free -h

# 壊れたコンテナを作り直す（-v は付けない）
cd ~/IS_Auth_PJ/keycloak
sudo docker compose down
sudo docker compose up -d
sudo docker compose logs -f
```

確認：`free -h` の `Swap:` の行が `2.0Gi` になっていること。

## 2.8 管理コンソールにログイン

ブラウザで開く URL：

```text
https://<KEYCLOAK_FQDN>:8443/admin/
```

### ブラウザでタイムアウトする（`ERR_CONNECTION_TIMED_OUT`）とき

まず、サーバー上で Keycloak が応答するか確認します。

```bash
curl -k https://localhost:8443/
```

- **応答がある** → セキュリティグループが原因です。EC2 のセキュリティグループのインバウンドルールで、**カスタム TCP 8443（送信元 0.0.0.0/0）** が開いているか確認してください。
- **応答がない** → Keycloak がまだ起動していません。2.7 のログを確認してください。
