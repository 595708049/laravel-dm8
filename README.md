# Laravel DM8 数据库驱动（wangl/laravel-dm8）

达梦数据库 DM8 的 Laravel 数据库驱动扩展包。

- Composer 包名：`wangl/laravel-dm8`
- GitHub 仓库：`595708049/laravel-dm8`
- 当前文档对应分支：`laravel-13`（Laravel 13 适配分支）

## 项目来源

本项目基于以下原始开发包修改而来：

- 原始开发包：`jackfinal/laravel-dm8`
- 原始项目地址：https://github.com/Jackfinal/laravel-dm8.git
- 原始项目说明中注明其底层参考 `yajra/oci8`（Thanks to @yajra）

本仓库在 `jackfinal/laravel-dm8` 的基础上完成了 Laravel 11 兼容适配，并在独立的 `laravel-13` 分支中完成了 Laravel 13 适配及达梦运行时问题修复。原 Laravel 11 兼容代码保留在 `master` 分支，不会被 Laravel 13 改动覆盖。

## 分支与适用范围

| 分支 | 适用 Laravel 版本 | 说明 |
| :--- | :--- | :--- |
| `master` | Laravel 10.x / 11.x | 保留原有 Laravel 11 适配代码（对应 `v1.0.13` 及以前版本），未加入 Laravel 13 改动 |
| `laravel-13` | Laravel 13.x（代码保留 Laravel 10/11 兼容判断） | Laravel 13 兼容修复 + 达梦运行时修复，推荐 Laravel 13 使用（对应 `v1.1.0` 及后续版本） |

后续如需维护 Laravel 11，可直接切换到 `master` 分支或检出标签 `v1.0.13`。

## 本分支修改内容（相对原始开发包）

### 1. Laravel 13 框架接口兼容

- `src/Dm8/Dm8Connection.php`
  - 按当前 Laravel 版本反射判断语法类构造函数：Laravel 13 使用 `new QueryGrammar($this)` / `new SchemaGrammar($this)`，Laravel 10/11 回退到无参构造后调用 `setConnection($this)`。
  - 移除 Laravel 13 已删除的 `parent::withTablePrefix()` 调用，改为直接设置语法表前缀并追加 `schema_prefix`。
- `src/Dm8/Eloquent/DmEloquent.php`
  - `insertAndSetId(Builder $query, $attributes)` 移除 `array` 参数类型和 `: void` 返回类型，与 Laravel 13 父类签名一致。
- `src/Dm8/Query/Grammars/DmGrammar.php`
  - `wrapTable($table, $prefix = null)` 适配 Laravel 13 新签名；不再使用已删除的 `$tablePrefix` 属性，改用连接表前缀。
  - 表名未显式指定 schema 时自动追加配置中的 `prefix_schema`。
  - 补充 `use PDO;`。
  - `compileInsertGetId()` 遍历调用栈查找 Eloquent Builder，避免固定栈帧下标在 Laravel 13 下失效；返回普通 `insert` SQL，兼容现有 `DmProcessor::processInsertGetId()` 执行流程。
  - `compileUpsert()` 编译为达梦 `MERGE INTO`，过滤 `$uniqueBy` 中的唯一键列（达梦禁止在 `ON` 匹配列上执行 `UPDATE SET`），并兼容更新列为空的情况。
- `src/Dm8/Schema/Grammars/DmGrammar.php`
  - `wrapTable($table, $prefix = null)` 适配 Laravel 13 新签名，避免表名已带 schema 时重复添加前缀。
  - `compileTableExists($schema = null, $table = null)` 兼容 Laravel 13 传入 `schema`、`table` 的签名，同时保留旧版无参调用方式。
  - `compileRenameColumn(Blueprint $blueprint, Fluent $command)` 适配 Laravel 13 两参数且返回字符串的要求。
- `src/Dm8/Schema/DmBuilder.php`
  - `createBlueprint($table, ?Closure $callback = null)` 适配 Laravel 13 可空回调签名。
  - 根据 `Blueprint` 构造函数首参类型反射判断：Laravel 13 传入 `Connection`，Laravel 10/11 传入 `table` 与 `prefix`。
- `src/Dm8/Schema/Comment.php`
  - 将不存在的 `OracleBlueprint` 类型提示替换为 `Illuminate\Database\Schema\Blueprint`。

### 2. 达梦运行时与查询兼容修复

- `src/Dm8/Connectors/DmConnector.php`
  - 通过 PDO 属性正确注入字符集：PHP 8.5+ 使用 `Pdo\Dm::CHARSET`，旧版本回退 `PDO::DM_CHARSET`，不再写入无效的 `options['charset']`。
  - 解决达梦数据库 UTF-8 数据被按系统编码读取导致的中文乱码与 JSON 序列化报错。
- `src/Dm8/Query/DmBuilder.php`
  - 新增 `insertOrIgnore()`：逐行插入并忽略达梦唯一约束冲突（错误码 `-6602` / 消息包含“唯一性约束”），修复 `DatabaseStore` / `RateLimiter` 等场景下 `This database engine does not support inserting while ignoring errors`。
- `src/Dm8/Query/Processors/DmProcessor.php`
  - `processSelect()` 恢复返回标准对象结果（列名小写），保留 UTF-8 编码修复逻辑，不再将 `null` 转为空字符串或强制转换数值类型。
  - 修复 `DB::table(...)->first()->field`、`value()` 以及数据库缓存读取等依赖对象访问的用法。
- `composer.json`
  - `illuminate/database`、`illuminate/pagination`、`illuminate/support`、`illuminate/validation` 版本约束扩展为 `^10|^11|^12|^13`。
  - 更新包描述，明确支持 Laravel 10 / 11 / 12 / 13。

## 已验证环境与项

- 验证环境：PHP 8.5.14、Laravel 13.46.0、达梦 DM8（Schema：`MDJF`）
- 已通过验证：
  - 连接实例使用 `LaravelDm8\Dm8\Dm8Connection`
  - 查询构建器返回对象，`DB::table(...)->first()`、`value()` 正常
  - 中文 UTF-8 读取正常（`区中心工作人员`）
  - Eloquent 查询、新增、更新、回读正常，事务回滚无残留
  - `DmEloquent` 新增正常（`insertAndSetId` + `insertGetId`）
  - `Cache::put` / `Cache::get` / `Cache::add`、`RateLimiter::hit` 正常（数据库缓存驱动）
  - `insertOrIgnore`、`MERGE INTO` upsert 正常
  - `Schema::hasTable()`（存在/不存在）、`hasColumn()`、`getColumnListing()` 正常
  - Schema pretend 建表、序列、触发器、重命名列 SQL 正常生成

## 安装

要求：PHP >= 8.1、已安装达梦 PHP PDO 扩展（`pdo_dm`）、Laravel 10/11/12/13。

Laravel 13 使用 `laravel-13` 分支版本：

```bash
composer require wangl/laravel-dm8:^1.1
```

需要保留原 Laravel 11 代码时，使用 `master` 分支或标签 `v1.0.13`：

```bash
composer require wangl/laravel-dm8:1.0.13
```

## 服务提供者

Laravel 5.5+ 默认通过包自动发现加载以下服务提供者；如项目关闭了自动发现，可手动注册：

```php
LaravelDm8\Dm8\Dm8ServiceProvider::class,
LaravelDm8\Dm8\Dm8ValidationServiceProvider::class,
```

## 配置

在 `config/database.php` 中添加 `dm` 连接（或直接使用 `.env` 配合包配置）：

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

`.env` 示例：

```ini
DB_CONNECTION=dm
DB_HOST=127.0.0.1
DB_PORT=5236
DB_DATABASE=MDJF
DB_USERNAME=SYSDBA
DB_PASSWORD=your_password
DB_CHARSET=UTF8
DB_SCHEMA=MDJF
```

说明：

- `DB_CHARSET` 推荐保持 `UTF8`，驱动会自动把它设置到 PDO 字符集属性，无需额外在 `options` 中传 `charset`。
- `DB_SCHEMA` 对应 `prefix_schema`，未显式指定 schema 的表名会自动补上该前缀；达梦按当前模式解析表名时尤其需要配置。

## 使用示例

```php
use Illuminate\Support\Facades\DB;

$user = DB::table('users')->where('username', 'qzzx01')->first();
echo $user->name;
```

Eloquent 模型可继承普通 `Illuminate\Database\Eloquent\Model`，也可按需继承达梦专用模型：

```php
class User extends \LaravelDm8\Dm8\Eloquent\DmEloquent
{
    protected $table = 'users';
    protected $binaries = ['avatar'];
    public $sequence = 'users_id_seq';
}
```

## 已知限制

- Laravel 13 新 Schema 元数据接口 `Schema::getTables()`、`Schema::getColumns()`、`Schema::getIndexes()` 尚未实现，调用会抛出不支持异常；当前 `hasTable()`、`hasColumn()`、`getColumnListing()` 已可用。
- `Schema\Comment` 与 `Schema\DmAutoIncrementHelper` 中部分 DDL 语句尚未统一拼接 `prefix_schema` 前缀，在配置了 `prefix_schema` 且使用表/列注释或删除自增对象时需注意。
- 原有 `src/Dm8/PDO/DmDriver.php` 与 `Dm8Connection::getDoctrineDriver()` 属于 Doctrine DBAL 遗留代码，当前 Laravel 10+ 未使用，保留未删除。

## License

The MIT License (MIT). Please see [LICENSE.md](LICENSE.md) for more information.
