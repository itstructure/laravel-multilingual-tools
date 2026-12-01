<?php

namespace Itstructure\Mult\Tests\Models;

use Itstructure\Mult\Models\Language;
use Itstructure\Mult\Tests\TestCase;

/**
 * @package Itstructure\Mult\Tests\Models
 */
class LanguageTest extends TestCase
{
    public function testLists(): void
    {
        $this->createLanguages();

        $this->assertSame(['en', 'ru'], Language::shortLanguageList());
        $this->assertCount(2, Language::languageList());
        $this->assertSame('en', Language::defaultLanguage()->short_name);
    }

    public function testNewDefaultLanguageResetsTheOldOne(): void
    {
        list($en) = $this->createLanguages();

        $de = Language::create(['locale' => 'de-DE', 'short_name' => 'de', 'name' => 'Deutsch', 'default' => 1]);

        $this->assertSame(0, $this->defaultOf($en->id));
        $this->assertSame(1, $this->defaultOf($de->id));
    }

    public function testEditDefaultLanguageKeepsItDefault(): void
    {
        list($en, $ru) = $this->createLanguages();

        $en->name = 'English (US)';
        $en->save();

        $this->assertSame(1, $this->defaultOf($en->id));
        $this->assertSame(0, $this->defaultOf($ru->id));
        $this->assertSame('en', Language::defaultLanguage()->short_name);
    }

    public function testLanguageWithSmallerIdCanBecomeDefault(): void
    {
        list($en, $ru) = $this->createLanguages();

        $ru->default = 1;
        $ru->save();
        $this->assertSame(0, $this->defaultOf($en->id));
        $this->assertSame(1, $this->defaultOf($ru->id));

        $en = Language::findOrFail($en->id); // As in a controller: the entry is taken from DB again
        $en->default = 1;
        $en->save();
        $this->assertSame(1, $this->defaultOf($en->id));
        $this->assertSame(0, $this->defaultOf($ru->id));
    }
}
