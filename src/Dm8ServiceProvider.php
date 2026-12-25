<?php

namespace Lmo\LaravelDm8;

use Illuminate\Database\Connection;
use Illuminate\Support\ServiceProvider;
use Lmo\LaravelDm8\Connectors\DmConnector as Connector;

class Dm8ServiceProvider extends ServiceProvider
{
    /**
     * Indicates if loading of the provider is deferred.
     *
     * @var bool
     */
    protected $defer = false;

    /**
     * Boot Oci8 Provider.
     */
    public function boot()
    {
        $this->publishes([
            __DIR__.'/../config/dm.php' => config_path('dm.php'),
        ], 'dm');

        $this->enforceApplicationTimezone();
    }

    /**
     * 强制应用运行时区为东八区（Asia/Shanghai）。
     *
     * 安装本包即生效，业务项目无需配置 app.timezone / APP_TIMEZONE，
     * 避免线上环境时区为 UTC 导致时间显示与日期校验偏差 8 小时。
     */
    protected function enforceApplicationTimezone(): void
    {
        if ($this->app->bound('config')) {
            $this->app->make('config')->set('app.timezone', Dm8Connection::APP_TIMEZONE);
        }

        date_default_timezone_set(Dm8Connection::APP_TIMEZONE);
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        if (file_exists(config_path('dm.php'))) {
            $this->mergeConfigFrom(config_path('dm.php'), 'database.connections');
        } else {
            $this->mergeConfigFrom(__DIR__.'/../config/dm.php', 'database.connections');
        }

        $this->app->bind('db.connector.dm', Connector::class);
        Connection::resolverFor('dm', static fn ($connection, $database, $prefix, $config) =>
            new Dm8Connection($connection, $database, $prefix, $config));
    }

    /**
     * Get the services provided by the provider.
     *
     * @return string[]
     */
    public function provides()
    {
        return [];
    }
}
