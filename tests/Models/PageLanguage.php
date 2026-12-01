<?php

namespace Itstructure\Mult\Tests\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Translate model. Without the "language()" relation on purpose: README says it is not necessary.
 *
 * @package Itstructure\Mult\Tests\Models
 */
class PageLanguage extends Model
{
    protected $table = 'pages_languages';

    protected $fillable = ['pages_id', 'languages_id', 'title', 'description'];
}
