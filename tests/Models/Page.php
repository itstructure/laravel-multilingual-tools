<?php

namespace Itstructure\Mult\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Itstructure\Mult\Traits\MultilingualModelTrait;

/**
 * Main model, as in README.
 *
 * @package Itstructure\Mult\Tests\Models
 */
class Page extends Model
{
    use MultilingualModelTrait;

    protected $table = 'pages';

    protected $fillable = ['active', 'alias'];
}
