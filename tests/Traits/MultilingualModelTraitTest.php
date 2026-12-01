<?php

namespace Itstructure\Mult\Tests\Traits;

use Illuminate\Support\Facades\DB;
use Itstructure\Mult\Tests\Models\{Article, Page, PageLanguage};
use Itstructure\Mult\Tests\TestCase;

/**
 * @package Itstructure\Mult\Tests\Traits
 */
class MultilingualModelTraitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createPagesTables();
        $this->createLanguages();
    }

    /**
     * @param array $translates
     * @return Page
     */
    private function createPage(array $translates = []): Page
    {
        $page = new Page();
        $page->active = 1;
        $page->alias = 'first-page';
        foreach ($translates as $key => $value) {
            $page->{$key} = $value;
        }
        $page->save();

        return $page;
    }

    public function testSaveAndReadTranslates(): void
    {
        $page = $this->createPage(['title_en' => 'Page 1', 'title_ru' => 'Страница 1', 'description_en' => 'Description 1']);

        $this->assertSame(2, PageLanguage::count());

        $page = Page::findOrFail($page->id);
        $this->assertSame('Page 1', $page->title_en);
        $this->assertSame('Страница 1', $page->title_ru);
        $this->assertSame('Description 1', $page->description_en);
        $this->assertNull($page->description_ru);
        $this->assertSame('first-page', $page->alias);
        $this->assertSame(1, (int)$page->active);
    }

    public function testUpdateTranslates(): void
    {
        $page = $this->createPage(['title_en' => 'Page 1']);

        $page = Page::findOrFail($page->id);
        $page->title_en = 'New title';
        $page->title_ru = 'Новый заголовок';
        $page->save();

        $page = Page::findOrFail($page->id);
        $this->assertSame('New title', $page->title_en);
        $this->assertSame('Новый заголовок', $page->title_ru);
        $this->assertSame(2, PageLanguage::count());
    }

    public function testSaveTheSameValuesTwice(): void
    {
        $page = $this->createPage(['title_en' => 'Page 1']);

        $page->title_en = 'Page 1';
        $page->save();
        $page->save();

        $this->assertSame(1, PageLanguage::count());
        $this->assertSame('Page 1', Page::findOrFail($page->id)->title_en);
    }

    public function testTimestampsAreFilled(): void
    {
        $page = $this->createPage(['title_en' => 'Page 1']);

        $row = DB::table('pages')->where('id', $page->id)->first();
        $this->assertNotNull($row->created_at);
        $this->assertNotNull($row->updated_at);
    }

    public function testTranslateModelWithoutLanguageRelation(): void
    {
        $page = $this->createPage(['title_en' => 'Page 1', 'title_ru' => 'Страница 1']);

        $this->assertFalse(method_exists(PageLanguage::class, 'language'));
        $this->assertSame('Страница 1', Page::findOrFail($page->id)->title_ru);
    }

    public function testCustomQueryOnTranslateListDoesNotBreakGetter(): void
    {
        $page = $this->createPage(['title_en' => 'Page 1', 'title_ru' => 'Страница 1']);

        $page = Page::findOrFail($page->id);
        $ru = $page->translateList()->where('languages_id', 2)->get();

        $this->assertCount(1, $ru);
        $this->assertSame('Page 1', $page->title_en);
    }

    public function testEagerLoadedTranslatesAreUsedWithoutQueries(): void
    {
        $this->createPage(['title_en' => 'Page 1', 'title_ru' => 'Страница 1']);

        $page = Page::with('translateList')->firstOrFail();
        $page->title_en; // Languages are read here once

        DB::enableQueryLog();
        $this->assertSame('Page 1', $page->title_en);
        $this->assertSame('Страница 1', $page->title_ru);
        $page->created_at;
        $page->updated_at;
        $page->alias;
        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function testModelWithOwnBootedMethodSavesTranslates(): void
    {
        $article = new Article();
        $article->alias = 'article';
        $article->title_en = 'Article';
        $article->save();

        $this->assertTrue(Article::$bootedCalled);
        $this->assertSame('Article', Article::findOrFail($article->id)->title_en);
    }

    public function testDefaultTranslate(): void
    {
        $page = $this->createPage(['title_en' => 'Page 1', 'title_ru' => 'Страница 1']);

        $this->assertSame('Page 1', $page->defaultTranslate('title'));
        $this->assertSame('Page 1', $page->defaultTranslate()->title);
    }

    public function testDefaultTranslateTakesAnotherLanguageIfDefaultIsEmpty(): void
    {
        $page = $this->createPage(['title_en' => '', 'title_ru' => 'Страница 1']);

        $this->assertSame('Страница 1', $page->defaultTranslate('title'));
    }

    public function testDefaultTranslateIfNotExists(): void
    {
        $page = $this->createPage(['title_ru' => 'Страница 1']);

        $this->assertSame('-', $page->defaultTranslate('description'));
        $this->assertSame('none', $page->defaultTranslate('description', 'none'));
    }
}
