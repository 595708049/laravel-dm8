# Laravel DM8 数据库驱动（wangl/laravel-dm8）

达梦数据库 DM8 的 Laravel 数据库驱动扩展包。

- Composer 包名：`wangl/laravel-dm8`
- GitHub 仓库：`595708049/laravel-dm8`
- 当前文档对应分支：`master`（1.x，Laravel 10/11）

> **先按 Laravel 版本选择版本线**
>
> | 版本线 | 分支 | 适配 Laravel | PHP | 安装命令 |
> | :--- | :--- | :--- | :--- | :--- |
> | `1.x`（当前默认分支） | `master` | Laravel 10.x / 11.x | `^8.1` | `composer require wangl/laravel-dm8:^1.0` |
> | `2.x` | `laravel-13` | Laravel 13.x | `^8.5` | `composer require wangl/laravel-dm8:^2.0` |
>
> - `master`（1.x）仅面向 Laravel 10 / 11，不含 Laravel 13 适配代码。
> - 不带版本号执行 `composer require wangl/laravel-dm8` 会安装最新稳定版 `2.x`（Laravel 13 版本）；Laravel 10 / 11 项目必须显式指定 `^1.0`。
> - Laravel 13 的环境要求、修改内容与迁移注意事项见 `laravel-13` 分支的 README。

## 项目来源

本项目基于以下原始开发包修改而来：

- 原始开发包：`jackfinal/laravel-dm8`
- 原始项目地址：https://github.com/Jackfinal/laravel-dm8.git
- 原始项目说明中注明其底层参考 `yajra/oci8`（Thanks to @yajra）

本仓库在 `jackfinal/laravel-dm8` 的基础上完成了 Laravel 10/11 兼容适配。`master` 分支保留这一版本的原有代码，未覆盖为 Laravel 13 的改动；Laravel 13 适配在独立的 `laravel-13` 分支（2.x）中维护。

## 分支与适用范围

| 分支 | 版本线 | 适用 Laravel 版本 | 说明 |
| :--- | :--- | :--- | :--- |
| `master`（当前分支） | `1.x` | Laravel 10.x / 11.x | 原版适配代码，含标签 `v1.0.13`、`v1.1.x` |
| `laravel-13` | `2.x` | Laravel 13.x | 基于 `lmo/laravel-dm8` v2.0.0 合并运行时修复，含标签 `v2.0.0` 及后续版本；修改详情见该分支 README |

需要使用 Laravel 10 / 11 时，请安装 `^1.0`（或锁定 `1.0.13` 的原版适配）；Laravel 13 请使用 `^2.0`。

## 本分支（Laravel 11 原版）修改概览

基于 `jackfinal/laravel-dm8` 的 Laravel 11 兼容性优化：

- `src/Dm8/Dm8ServiceProvider.php`：补充类型声明（含 `void` 返回类型），调整服务提供者方法顺序。
- `src/Dm8/Dm8Connection.php`：补充参数/返回类型，使用 `static` 返回类型，优化配置读取与 `causedByLostConnection`。
- `src/Dm8/Query/Grammars/DmGrammar.php`：补充类型声明，修复 `compileTableExpression` 中 `limit`/`offset` 判断逻辑。
- `src/Dm8/Query/DmBuilder.php`：补充类型声明，优化 `whereIn`、`from` 等方法签名。
- `src/Dm8/Eloquent/DmEloquent.php`：补充类型声明，`update` 返回 `bool`，明确 `newBaseQueryBuilder` 返回类型。
- `tests/`：补充单元测试与集成测试目录及基础测试文件。

完整的 Laravel 11 适配记录见 [UPDATE_LOG.md](UPDATE_LOG.md)。

## 安装

Laravel 10 / 11：

```bash
composer require wangl/laravel-dm8:^1.0
```

Laravel 13（`laravel-13` 分支，2.x）：

```bash
composer require wangl/laravel-dm8:^2.0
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

- `DB_CHARSET` 推荐设置为 `UTF8`。
- `DB_SCHEMA` 对应 `prefix_schema`，用于未显式指定 schema 的表名解析。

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

## License

The MIT License (MIT). Please see [LICENSE.md](LICENSE.md) for more information.
