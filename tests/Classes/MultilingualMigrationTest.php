<?php

namespace Itstructure\Mult\Tests\Classes;

use Illuminate\Support\Facades\Schema;
use Itstructure\Mult\Classes\MultilingualMigration;
use Itstructure\Mult\Tests\TestCase;

/**
 * @package Itstructure\Mult\Tests\Classes
 */
class MultilingualMigrationTest extends TestCase
{
    public function testCreateAndDropMultilingualTable(): void
    {
        $this->createPagesTables();

        $this->assertTrue(Schema::hasColumns('pages', ['id', 'active', 'alias', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('pages_languages', ['pages_id', 'languages_id', 'title', 'description', 'created_at', 'updated_at']));
        $this->assertFalse(Schema::hasColumn('pages', 'title'));

        $migration = new class extends MultilingualMigration {};
        $migration->dropMultilingualTable('pages');

        $this->assertFalse(Schema::hasTable('pages'));
        $this->assertFalse(Schema::hasTable('pages_languages'));
        $this->assertSame('languages_id', MultilingualMigration::keyToLanguageTable());
    }
}
