# 勤怠管理アプリ

## アプリケーション概要

一般ユーザーの出退勤・休憩時間の記録と、管理者による勤怠管理を行うWebアプリケーションです。

一般ユーザーは勤怠情報の確認や修正申請ができ、管理者はスタッフの勤怠情報の確認・修正や申請の承認ができます。

## 主な機能

### 一般ユーザー

- ユーザー登録・ログイン・ログアウト
- 出勤・退勤の打刻
- 休憩開始・終了の打刻
- 月次勤怠一覧の表示
- 勤怠詳細の確認
- 勤怠修正申請
- 修正申請一覧・詳細の確認

### 管理者

- 管理者ログイン・ログアウト
- 日次勤怠一覧の表示
- スタッフ一覧の表示
- スタッフ別月次勤怠一覧の表示
- 勤怠詳細の確認・修正
- 修正申請一覧の表示
- 修正申請の詳細確認・承認

## 使用技術

- PHP 8.2
- Laravel 10
- MySQL 8.4
- Laravel Fortify
- Laravel Sail
- Docker / Docker Compose
- Blade
- HTML / CSS
- Vite
- PHPUnit

## ER図

![ER図](docs/er-diagram2.png)

## 環境構築

### 1. リポジトリのクローン

```bash
git clone https://github.com/ss191919/attendance-app.git
cd attendance-app
```

### 2. Composerの依存パッケージをインストール

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php82-composer:latest \
    composer install
```

### 3. 環境設定ファイルの作成

```bash
cp .env.example .env
```

`.env` のデータベース設定を確認し、`DB_PASSWORD` に任意のパスワードを設定してください。

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=設定したパスワード
```

### 4. Dockerコンテナの起動

```bash
./vendor/bin/sail up -d
```

### 5. アプリケーションキーの生成

```bash
./vendor/bin/sail artisan key:generate
```

### 6. マイグレーション・シーディング

```bash
./vendor/bin/sail artisan migrate --seed
```

### 7. npmパッケージのインストール・ビルド

```bash
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

### 8. アプリケーションにアクセス

http://localhost

## ログイン情報

マイグレーション・シーディング実行後、以下のアカウントを利用できます。

| 権限 | メールアドレス | パスワード |
|---|---|---|
| 一般ユーザー | user1@example.com | password |
| 一般ユーザー | user2@example.com | password |
| 管理者 | user3@example.com | password |

### ログイン画面

- 一般ユーザー：http://localhost/login
- 管理者：http://localhost/admin/login

※ 上記アカウントは動作確認用です。

## URL

| サービス | URL |
|---|---|
| アプリケーション | http://localhost |
| phpMyAdmin | http://localhost:8080 |
| Mailpit | http://localhost:8025 |

## テスト

### 1. テスト用環境設定ファイルの作成

```bash
cp .env .env.testing
```

`.env.testing` の以下の項目を変更してください。

```env
APP_ENV=testing
DB_DATABASE=testing
```

その他のデータベース接続情報は `.env` と同じ設定を使用してください。

テスト用データベースは、SailのMySQL初回初期化時に自動作成されます。

### 2. テストの実行

```bash
./vendor/bin/sail artisan test --env=testing
```

※ テストは開発用データベースとは別の `testing` データベースで実行してください。

## 補足

- Laravel Sailを利用しているため、Mac本体へのPHP・Composerのインストールは不要です。
- メール認証機能とCSV出力機能は応用要件のため、基本機能には含めていません。
- Dockerコンテナを停止する場合は `./vendor/bin/sail down` を実行してください。
