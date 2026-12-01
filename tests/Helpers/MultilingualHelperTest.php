<?php

namespace Itstructure\Mult\Tests\Helpers;

use Itstructure\Mult\Helpers\MultilingualHelper;
use Itstructure\Mult\Tests\Models\Page;
use Itstructure\Mult\Tests\TestCase;

/**
 * @package Itstructure\Mult\Tests\Helpers
 */
class MultilingualHelperTest extends TestCase
{
    public function testFieldsTransformerWithGivenLanguages(): void
    {
        $rules = MultilingualHelper::fieldsTransformer([
            'title' => 'required|string',
            'description' => 'nullable|string',
        ], function ($fieldValue, $lang) {
            return $fieldValue . '|' . $lang;
        }, ['en', 'ru']);

        $this->assertSame([
            'title_en' => 'required|string|en',
            'title_ru' => 'required|string|ru',
            'description_en' => 'nullable|string|en',
            'description_ru' => 'nullable|string|ru',
        ], $rules);
    }

    public function testFieldsTransformerTakesLanguagesFromDatabase(): void
    {
        $this->createLanguages();

        $rules = MultilingualHelper::fieldsTransformer(['title' => 'required'], function ($fieldValue) {
            return $fieldValue;
        });

        $this->assertSame(['title_en' => 'required', 'title_ru' => 'required'], $rules);
    }

    public function testFillSavesFillableAndTranslateFieldsOnly(): void
    {
        $this->createPagesTables();
        $this->createLanguages();

        $page = MultilingualHelper::fill(new Page(), [
            '_token' => 'token',
            'id' => 100,
            'active' => 1,
            'alias' => 'first-page',
            'title_en' => 'Page 1',
            'title_ru' => 'Страница 1',
        ]);
        $page->save();

        $page = Page::firstOrFail();
        $this->assertNotSame(100, (int)$page->id);
        $this->assertSame('first-page', $page->alias);
        $this->assertSame('Page 1', $page->title_en);
        $this->assertSame('Страница 1', $page->title_ru);
    }
}
