<?php

namespace Itstructure\Mult\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Itstructure\Mult\Traits\MultilingualModelTrait;

/**
 * Main model with its own "booted()" method. It uses the same tables as Page.
 *
 * @package Itstructure\Mult\Tests\Models
 */
class Article extends Model
{
    use MultilingualModelTrait;

    public static $bootedCalled = false;

    protected $table = 'pages';

    protected $fillable = ['active', 'alias'];

    /**
     * @return string
     */
    public static function translateModelClass()
    {
        return PageLanguage::class;
    }

    /**
     * @return string
     */
    public function keyToMainModel()
    {
        return 'pages_id';
    }

    /**
     * @return void
     */
    protected static function booted()
    {
        static::$bootedCalled = true;
    }
}
