# 2. Keycloak サーバーの構築

> 作業するサーバー：**Keycloak サーバー**（新規作成）

## 2.1 EC2 インスタンスの作成

| 項目 | 設定 |
|---|---|
| 名前 | `keycloak` |
| AMI | **Ubuntu Server 26.04 LTS** |
| インスタンスタイプ | `t3.medium`（Keycloak は Java で動くのでメモリ 4GB 推奨） |
| キーペア | いつものもの |
| ストレージ | 20 GiB |
| セキュリティグループ | SSH（22）、カスタム TCP **8443**（送信元 0.0.0.0/0） |

作成後、**Elastic IP** を割り当て、パブリック DNS 名を 0 章のメモ `<KEYCLOAK_FQDN>` に書きます。

## 2.2 Docker のインストール

Docker 公式リポジトリからインストールします（Ubuntu 26.04 で動作確認済み）。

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
ls -a        # docker-compose.yml と .env.example があること
```

## 2.4 設定ファイル（.env）の作成

```bash
cp .env.example .env
vim .env
```

`KEYCLOAK_FQDN` を自分の値にします。

```ini
KEYCLOAK_FQDN=<KEYCLOAK_FQDN>
```

## 2.5 HTTPS 用の証明書を作る

```bash
cd ~/IS_Auth_PJ/keycloak
mkdir -p certs
FQDN=$(grep ^KEYCLOAK_FQDN .env | cut -d= -f2)
echo $FQDN                       # 自分の FQDN が表示されること

openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout certs/server.key -out certs/server.crt \
  -subj "/CN=${FQDN}" -addext "subjectAltName=DNS:${FQDN}"

chmod 644 certs/server.key
ls -l certs/
```

> **なぜ `chmod 644` が必要？**
> Keycloak のコンテナは root ではなく一般ユーザー（UID 1000）で動きます。
> `openssl` が作った秘密鍵は持ち主しか読めない権限（600）なので、コンテナから読めるように緩めます。
> 本来、秘密鍵を誰でも読める状態にするのは**よくありません**。実習用の割り切りです。

## 2.6 docker-compose.yml を読む

```yaml
services:
  keycloak:
    image: quay.io/keycloak/keycloak:26.8.2
    container_name: keycloak
    command: start
    environment:
      KC_BOOTSTRAP_ADMIN_USERNAME: admin        # 初期管理者
      KC_BOOTSTRAP_ADMIN_PASSWORD: admin
      KC_DB: dev-file                           # 内蔵の簡易 DB（ファイル保存）
      KC_HOSTNAME: https://${KEYCLOAK_FQDN}:8443   # 外から見た URL
      KC_HTTPS_CERTIFICATE_FILE: /opt/keycloak/conf/certs/server.crt
      KC_HTTPS_CERTIFICATE_KEY_FILE: /opt/keycloak/conf/certs/server.key
    volumes:
      - ./certs:/opt/keycloak/conf/certs:ro     # 2.5 で作った証明書
      - keycloak-data:/opt/keycloak/data        # 設定内容を保存する場所
    ports:
      - "8443:8443"
```

去年（Keycloak 23）からの主な変更点：

| 去年 | 今年（Keycloak 26） | 理由 |
|---|---|---|
| `KEYCLOAK_ADMIN` | `KC_BOOTSTRAP_ADMIN_USERNAME` | 名前が変わった |
| `KC_HOSTNAME: <FQDN>` ＋ `KC_HOSTNAME_STRICT_HTTPS` など | `KC_HOSTNAME: https://<FQDN>:8443` | ホスト名設定の仕組み（hostname v2）が変わり、URL で書くようになった |
| HTTP(8080) も公開 | HTTPS(8443) のみ | 平文の通信を残さない |

`${KEYCLOAK_FQDN}` の部分は、docker compose が同じフォルダの `.env` から読み込んで埋めます。

## 2.7 起動

```bash
sudo docker compose up -d
sudo docker compose logs -f
```

次のようなログが出たら起動完了です（30 秒〜1 分程度）。`Ctrl + C` でログ表示を抜けます。

```
INFO  [io.quarkus] (main) Keycloak 26.8.2 on JVM (powered by Quarkus ...) started in 19.196s. Listening on: https://0.0.0.0:8443
```

## 2.8 管理コンソールにログイン

ブラウザで `https://<KEYCLOAK_FQDN>:8443/admin/` を開きます（証明書の警告は 1 章と同様に進む）。

ユーザー名 `admin`、パスワード `admin` でサインインします。

![管理コンソールのログイン](images/kc-01-admin-login.png)

ログインすると、上部に黄色い帯で「一時的な管理者でログインしています」と表示されます。
本番では正式な管理者を作って一時管理者を削除しますが、実習ではこのまま進めます。

![管理コンソールのトップ](images/kc-02-admin-top.png)
