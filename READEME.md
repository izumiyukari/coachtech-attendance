# coachtech 勤怠管理アプリ

## 概要
COACHTECH 実践学習ターム 模擬案件中級


## 環境構築
```bash
# 1.リポジトリの取得
git clone git@github.com:izumiyukari/coachtech-attendance.git
cd coachtech-attendance

# 2.Dockerのビルド・起動
docker-compose up -d --build

# 3.Laravelの初期設定（PHPコンテナ内に入って実行）
docker-compose exec php bash

# ---以降はコンテナ内での操作 ---
# パッケージのインストール
composer install

# 環境設定ファイルの作成
cp .env.example .env
php artisan key:generate

# マイグレーション実行
php artisan migrate

# シーディング実行
php artisan db:seed
```


## テスト環境構築
```bash
# 1.テスト用のDBを作成（SSL無効化） ※password：root
mysql -h mysql -u root -p --ssl=0 -e "CREATE DATABASE IF NOT EXISTS testing;"

# 2.設定キャッシュをクリア
php artisan config:clear

# 3.テスト用DBのマイグレーションとSeed実行
php artisan migrate:fresh --seed --env=testing

# 4.テストの実行
php artisan test
```


## 開発環境URL
- **[phpMyAdmin]** (http://localhost:8080)
- **[ユーザ登録]** (http://localhost/register)
- **[ログイン]** (http://localhost/login)
- **[管理者ログイン画面]** (http://localhost/admin/login)


## 使用技術（実行環境）
- Language : PHP 8.1
- Framework : Laravel 8.83.29
- Database : MySQL 8.0.26
- Web Server: Nginx 1.21.1
- Tool/Library:
    ・Laravel Fortify(認証)  
    ・Mailtrap(メール送信テスト)  
    ・Docker/Docker Compose


## ER図
![ER図](./docs/er.drawio.png)


## 補足
- 対象ブラウザはChrome/Firefox/Safariの最新バージョンとし、旧ブラウザ対応は行わない。

- 開発テスト用に下記ユーザ情報を作成してあります。  
 (一般ユーザーの勤怠は３ヶ月分登録されています)
| 権限 | 名前 | メールアドレス | パスワード |
| :--- | :--- | :--- | :--- |
| **管理者** | 管理者 | `admin@example.com` | `admin000` |
| **一般** | テストユーザ1 | `test1@example.com` | `test1111` |
| **一般** | テストユーザ2 | `test2@example.com` | `test2222` |
| **一般** | テストユーザ3 | `test3@example.com` | `test3333` |