<?php

namespace Itstructure\Mult\Tests\Commands;

use Itstructure\Mult\Models\Language;
use Itstructure\Mult\Tests\TestCase;

/**
 * The command runs the seeder. In an application the seeder is published to "database/seeders"
 * and is autoloaded there, here it is loaded from the package.
 *
 * @package Itstructure\Mult\Tests\Commands
 */
class DatabaseCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        require_once __DIR__ . '/../../database/seeders/MultSeeder.php';
    }

    public function testSeedCreatesDefaultEnglishLanguage(): void
    {
        $this->artisan('mult:database', ['--only' => 'seed'])->run();

        $language = Language::defaultLanguage();
        $this->assertNotNull($language);
        $this->assertSame('en', $language->short_name);
        $this->assertSame('en-US', $language->locale);
        $this->assertSame('English', $language->name);
        $this->assertNotNull($language->created_at);
        $this->assertSame(['en'], Language::shortLanguageList());
    }

    public function testMigrateAndSeed(): void
    {
        $this->artisan('mult:database')->run();

        $this->assertSame(['en'], Language::shortLanguageList());
    }
}
