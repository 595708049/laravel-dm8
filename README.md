# Laravel DM8 数据库驱动（wangl/laravel-dm8）

达梦数据库 DM8 的 Laravel 数据库驱动扩展包。

- Composer 包名：`wangl/laravel-dm8`
- GitHub 仓库：`https://github.com/595708049/laravel-dm8`
- 当前基线分支：`laravel-13`（对应 `2.x` 版本）
- 运行要求：PHP `^8.5`、Laravel `^13.0`、已安装达梦 PDO 扩展 `pdo_dm`
- Laravel 10 / 11 请使用 `master` 分支的 `1.x` 版本：`composer require wangl/laravel-dm8:^1.0`

## 项目来源

本包当前版本（`laravel-13` 分支 `2.x`）**基于 `lmo/laravel-dm8` v2.0.0 修改而来**：

- 上游包名：`lmo/laravel-dm8`
- 上游版本：`v2.0.0`（提交 `ebffeb8150e7746feae7a75d00ec7f54a8d95dd9`）
- 上游仓库：https://github.com/lxrmido/laravel-dm8
- 原作者：lxrmido（MIT License，保留原始 `LICENSE` 与作者署名）
- 上游包的原始代码结构参考 `jackfinal/laravel-dm8` / `yajra/oci8`

本仓库同时保留过早期基于 `jackfinal/laravel-dm8` 自研的 Laravel 10/11 驱动（`master` 分支、`v1.0.13` / `v1.1.x` 标签）。`laravel-13` 分支已切换为 `lmo/laravel-dm8:2.0.0` 基线并覆盖历史提交，旧版本仍可通过标签 `v1.1.1`、`v1.0.13` 找回；`master` 分支内容未改动。

## 相对 lmo/laravel-dm8 2.0.0 的合并修改

以下均为本项目此前在旧包上已验证的达梦运行时修复，已按 `lmo` 的代码结构迁移并实测：

| 文件 | 修改内容 |
| :--- | :--- |
| `src/Connectors/DmConnector.php` | 字符集改为通过 PDO 属性注入：PHP 8.5+ 使用 `Pdo\Dm::CHARSET`，旧版回退 `PDO::DM_CHARSET`（仅在无该属性常量时保留 `options['charset']`）。修复未生效导致中文按 GBK 读取产生乱码及 JSON 序列化失败的问题。 |
| `src/Query/DmBuilder.php` | 新增 `insertOrIgnore(array $values): int`：逐行执行插入，仅忽略达梦唯一约束冲突（错误码 `-6602` 或消息含“唯一性约束”），用于数据库缓存 `DatabaseStore::add`、`RateLimiter::hit` 等场景，修复 `This database engine does not support inserting while ignoring errors`。 |
| `src/Query/Grammars/DmGrammar.php` | 新增 `compileUpsert()`：使用达梦 `MERGE INTO ... USING (SELECT ... FROM DUAL UNION ALL ...) ... WHEN MATCHED / WHEN NOT MATCHED` 实现 `upsert()`；过滤 `$uniqueBy` 中的唯一键列（达梦不允许更新 `ON` 匹配列），兼容更新列为空及关联数组形式的更新值。修复数据库缓存 `putMany` 触发 `This database engine does not support upserts`。 |
| `config/dm.php` | 增加 `prefix_schema => env('DB_SCHEMA', '')` 默认配置项，与连接代码已有的 `prefix_schema` 支持保持一致。 |
| `src/Dm8ServiceProvider.php` | `boot()` 强制应用运行时区为东八区：`config('app.timezone')` 与 PHP 默认时区统一设为 `Asia/Shanghai`，业务项目无需再配置时区。 |
| `src/Dm8Connection.php` | 覆盖 `getPdo()` / `getReadPdo()` / `getDirectPdo()`：每个新建或断线重连的 PDO 连接首次使用时执行 `ALTER SESSION SET TIME_ZONE = '+08:00'`，强制达梦会话时区为东八区，保证 `CURRENT_TIMESTAMP`、`SYSDATE` 等数据库时间与应用一致。 |
| `composer.json` | 包名改为 `wangl/laravel-dm8`，补充当前仓库 homepage/support、作者信息，分支别名调整为 `dev-laravel-13: 2.x-dev`。 |

其余已验证能力为 `lmo/laravel-dm8:2.0.0` 原生具备，未改动其实现：

- Laravel 13 原生 Schema API（`hasTable`、`hasColumn`、`getColumns`、`getIndexes`、`getForeignKeys`、`getTables` 等）
- `ofMany` / 子查询 join 别名不附加 schema 前缀（`DmBuilder::fromSub/joinSub/crossJoinSub`）
- 查询结果对象返回、UTF-8 字符串读取
- 序列 + 触发器自增、LOB 绑定、分页/UNION/RETURNING 编译

## 已验证环境与项

- 环境：PHP 8.5.14、Laravel 13.46.0、达梦 DM8（Schema `MDJF`，`prefix_schema=MDJF`）
- 已验证：
  - 连接实例为 `Lmo\LaravelDm8\Dm8Connection`，`prefix_schema` 与 `charset=UTF8` 生效
  - `DB::table('users')->first()` 返回对象、中文 UTF-8 正常、`value()` 正常
  - 数据库缓存 `Cache::put/get/add/putMany`、`RateLimiter::hit` 正常
  - `insertOrIgnore` 重复键返回 `[1, 0]`；`upsert` 插入/更新均生效（`MERGE INTO`）
  - `Schema::hasTable`、`hasColumn`、`getColumnListing`、`getTables` 正常；Schema pretend 建表、序列、触发器、重命名列 SQL 正常
  - Eloquent 事务内新增/更新/查询正常并回滚无残留
  - 真实接口：`POST /api/v1/frontend/auth/login` 与需登录的 `GET /api/v1/frontend/work/disputes/overdue` 均返回 200（测试数据已清理）
  - 应用运行时区自动为 `Asia/Shanghai`；强制将达梦会话时区设为 `+00:00` 后重置连接，会话时区自动恢复为 `+08:00`

## 安装

```shell
composer require wangl/laravel-dm8:^2.0.1
```

若 Packagist 尚未同步 `v2.0.1`，先添加仓库源：

```json
{
    "repositories": [
        {"type": "vcs", "url": "https://github.com/595708049/laravel-dm8"}
    ]
}
```

Provider 支持 Composer 自动发现，无需在 `config/app.php` 重复注册：

```php
Lmo\LaravelDm8\Dm8ServiceProvider::class,
```

## 配置

`.env` 示例：

```ini
DB_CONNECTION=dm
DB_HOST=127.0.0.1
DB_PORT=5236
DB_DATABASE=USER
DB_USERNAME=USER
DB_PASSWORD=PASS
DB_CHARSET=UTF8
DB_SCHEMA=USER
```

`config/database.php` 的 `dm` 连接需包含（或直接使用包内 `config/dm.php` 默认值）：

```php
'dm' => [
    'driver' => 'dm',
    'tns' => env('DB_TNS', ''),
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '5236'),
    'database' => env('DB_DATABASE', ''),
    'username' => env('DB_USERNAME', ''),
    'password' => env('DB_PASSWORD', ''),
    'charset' => env('DB_CHARSET', 'UTF8'),
    'prefix' => env('DB_PREFIX', ''),
    'prefix_schema' => env('DB_SCHEMA', ''),
],
```

说明：

- `DB_CHARSET` 推荐保持 `UTF8`，驱动会自动把它写入 PDO 字符集属性，无需手动在 `options` 中传 `charset`。
- `prefix_schema` 对应 `DB_SCHEMA`，用于给未显式指定 schema 的表名补前缀；达梦按当前模式解析表名时需要配置。
- 保留 `tns`、旧 `hostname` 及 `dynamic(&$config)` 配置；动态配置回调在真正连接时执行。

## 时区约定（包内强制）

自 `v2.0.1` 起，时区行为由本包统一强制，业务项目无需再配置 `APP_TIMEZONE`、`config/app.php` 或 `config/database.php`：

- **应用运行时区**：`Dm8ServiceProvider::boot()` 将 `config('app.timezone')` 与 PHP 默认时区强制设为 `Asia/Shanghai`（`Dm8Connection::APP_TIMEZONE`）。即使项目 `.env` 误配 `APP_TIMEZONE=UTC` 或残留旧 `config:cache`，运行时仍为东八区。
- **达梦会话时区**：`Dm8Connection` 在写连接、读连接或直连 PDO 首次建立时执行 `ALTER SESSION SET TIME_ZONE = '+08:00'`（`Dm8Connection::SESSION_TIMEZONE`）；断线重连产生的新 PDO 会自动重新设置，保证 `CURRENT_TIMESTAMP`、`SYSDATE` 等数据库时间与应用一致。
- 如需整体调整时区，只需修改包内这两个常量并发布新版本；不要在业务项目里分别配置。

## 迁移需知

0. 所有数据表需包含唯一 ID
1. 因数据库限制，不能在 `migration` 中将 `VARCHAR` 类型字段转换为 `TEXT` 等
2. `migration` 中创建的索引命名规则为 `{table_name}_{row_name}_index`，复合索引为 `{table_name}_{row_name_1}_{row_name_2}_index`
3. `migration` 中以 `increments` 创建的自增主键使用 INT 主键、`{table_name}_{row_name}_seq` 序列及 `_trg` 触发器
4. 达梦中对象名称长度限制为 `128` 字符
5. 查询与 DDL 统一使用双引号并保留大小写；历史库中未加引号的序列/触发器可能已折叠为大写，升级既有库前需核对实际对象名与显式模型 `sequence`
6. Laravel 13 字段 `change()` 走原生接口，需重新写出要保留的 `default` / `nullable` 等修饰符

## License

The MIT License (MIT). 保留上游 `LICENSE` 文件及原作者署名 lxrmido。
