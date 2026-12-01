<?php

namespace Itstructure\Mult\Tests;

use Illuminate\Database\Schema\Blueprint;
use Itstructure\Mult\Classes\MultilingualMigration;
use Itstructure\Mult\Models\Language;
use Itstructure\Mult\MultServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

/**
 * Base test case.
 *
 * The package supports PHP 7.3+ and Laravel 8+, so the tests must run there too:
 * no syntax newer than PHP 7.3 and only PHPUnit assertions that exist in PHPUnit 9 ... 12.
 *
 * @package Itstructure\Mult\Tests
 */
abstract class TestCase extends OrchestraTestCase
{
    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        // A real database server keeps tables between tests (SQLite in memory is new for each test).
        if (getenv('DB_CONNECTION') === 'mysql') {
            $this->app['db']->connection()->getSchemaBuilder()->dropAllTables();
        }

        // The "languages" table from the package migration.
        $this->artisan('migrate')->run();
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     * @return array
     */
    protected function getPackageProviders($app)
    {
        return [MultServiceProvider::class];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     * @return void
     */
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'mult');

        // By default SQLite in memory. MySQL / MariaDB: set DB_CONNECTION=mysql and DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD.
        if (getenv('DB_CONNECTION') === 'mysql') {
            $app['config']->set('database.connections.mult', [
                'driver' => 'mysql',
                'host' => getenv('DB_HOST') ?: '127.0.0.1',
                'port' => getenv('DB_PORT') ?: '3306',
                'database' => getenv('DB_DATABASE') ?: 'mult',
                'username' => getenv('DB_USERNAME') ?: 'root',
                'password' => getenv('DB_PASSWORD') ?: '',
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
            ]);
            return;
        }

        $app['config']->set('database.connections.mult', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    /**
     * Create "pages" and "pages_languages" tables, as in README.
     * @return void
     */
    protected function createPagesTables(): void
    {
        $migration = new class extends MultilingualMigration {};

        $migration->createMultilingualTable('pages', function (Blueprint $table) {
            $table->string('title', 64)->nullable();
            $table->text('description')->nullable();

        }, function (Blueprint $table) {
            $table->unsignedTinyInteger('active')->default(0);
            $table->string('alias', 64)->nullable();
        });
    }

    /**
     * Create English (default) and Russian languages.
     * @return array [Language $en, Language $ru]
     */
    protected function createLanguages(): array
    {
        $en = Language::create(['locale' => 'en-US', 'short_name' => 'en', 'name' => 'English', 'default' => 1]);
        $ru = Language::create(['locale' => 'ru-RU', 'short_name' => 'ru', 'name' => 'Русский', 'default' => 0]);

        return [$en, $ru];
    }

    /**
     * @param int $id
     * @return int
     */
    protected function defaultOf(int $id): int
    {
        return (int)Language::query()->whereKey($id)->value('default');
    }
}
