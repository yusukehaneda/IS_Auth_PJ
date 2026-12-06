# 3. realm とユーザーの準備：コピペ集

[← コピペ集の目次](README.md)

> 作業する場所：**ブラウザ（Keycloak 管理コンソール）**

## 3.1 realm `campus` を作る

Realm name：

```text
campus
```

## 3.2 role_list の設定

Client scopes の検索欄：

```text
role_list
```

## 3.3 テストユーザーを作る

| 項目 | 値 |
|---|---|
| Email verified | On |
| Username | `testuser` |
| Email | `testuser@example.com` |
| First name | `Taro` |
| Last name | `Test` |
| Password | `password123`（Temporary は Off） |

## 3.4 IdP の証明書をコピーしておく

Realm settings → Keys の **RS256** の Certificate をコピーして、メモ帳などに保存しておきます
（4.5 と 5.4 で使います）。
