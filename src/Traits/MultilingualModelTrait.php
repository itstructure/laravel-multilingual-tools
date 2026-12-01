<?php
namespace Itstructure\Mult\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{HasMany, HasOne};
use Illuminate\Database\Eloquent\Collection;
use Itstructure\Mult\Classes\MultilingualMigration;
use Itstructure\Mult\Models\Language;

/**
 * Class MultilingualModelTrait
 *
 * @property Collection|Model[] $translateList
 *
 * @method HasMany hasMany($related, $foreignKey = null, $localKey = null)
 * @method HasOne hasOne($related, $foreignKey = null, $localKey = null)
 * @method bool isFillable($key)
 *
 * @package Itstructure\Mult\Traits
 *
 * @author Andrey Girnik <girnikandrey@gmail.com>
 */
trait MultilingualModelTrait
{
    /**
     * Container for temporary storage of translation data.
     * @var array
     */
    protected $tmpTranslateStorage = [];

    /**
     * Languages of the application: [short_name => id]. They are read from DB once for a model object.
     * @var array|null
     */
    protected $tmpLanguageMap = null;

    /**
     * Return related translate model name.
     * @return string
     */
    public static function translateModelClass()
    {
        $primaryClass = new \ReflectionClass(static::class);
        return $primaryClass->getNamespaceName() . '\\' . $primaryClass->getShortName() . 'Language';
    }

    /**
     * Override model magic getter. Return translate for field.
     * Example: if we try $model->title_en, we will get 'title' in english.
     * If translates are loaded already (for example by Page::with('translateList')), they are used without new queries.
     * @param string $name field name.
     * @return mixed|null
     */
    public function __get($name)
    {
        if (false === $this->isMultiLanguageField($name)) {
            return parent::__get($name);
        }

        $nameArray = explode('_', $name);
        $lang = array_pop($nameArray);
        $field = implode('_', $nameArray);

        $languageId = $this->languageMap()[$lang];
        $keyToLanguageTable = MultilingualMigration::keyToLanguageTable();

        if ($this->relationLoaded('translateList')) {
            $translate = $this->getRelation('translateList')->first(function ($translate) use ($keyToLanguageTable, $languageId) {
                return $translate->{$keyToLanguageTable} == $languageId;
            });
        } else {
            $translate = $this->translateList()->where($keyToLanguageTable, $languageId)->first();
        }

        return null === $translate ? null : $translate->{$field};
    }

    /**
     * Override model magic setter. Set translation for the field.
     * For example $model->title_en  will save title field in translate model where
     * languages_id => record in language with 'en' locale.
     * Simple fields are set if they are fillable. Timestamps are set always, Laravel sets them itself.
     * @param string $name  name of field.
     * @param mixed  $value value to be stored in field.
     * @return void
     */
    public function __set($name, $value)
    {
        if (false === $this->isMultiLanguageField($name)) {
            if ($this->isFillable($name) || $this->isTimestampField($name)) {
                parent::__set($name, $value);
            }
            return;
        }

        $nameArray = explode('_', $name);
        $lang = array_pop($nameArray);
        $field = implode('_', $nameArray);

        $this->tmpTranslateStorage[$lang][$field] = $value;
    }

    /**
     * Return key name of relation between main table and translations table.
     * @return string
     */
    public function keyToMainModel()
    {
        /* @var Model $this */
        return $this->table . '_id';
    }

    /**
     * Return translations table name.
     * @return string
     */
    public function translateTableName()
    {
        /* @var Model $this */
        return $this->table . '_' . MultilingualMigration::LANGUAGE_TABLE_NAME;
    }

    /**
     * Return related translated queries.
     * A new relation object is returned each time, so conditions of one query do not get in to another.
     * @return HasMany
     */
    public function translateList()
    {
        return $this->hasMany(static::translateModelClass(), $this->keyToMainModel(), MultilingualMigration::PRIMARY_KEY_NAME);
    }

    /**
     * Returns default translate. If field name is given, we can take an alternative
     * translate when default translate value is empty.
     * @param string|null $field
     * @param string $ifNotExistsValue
     * @return string
     */
    public function defaultTranslate(?string $field = null, string $ifNotExistsValue = '-')
    {
        $defaultLanguage = Language::defaultLanguage();

        $defaultTranslate = $this->translateList()->where(
            MultilingualMigration::keyToLanguageTable(),
            null === $defaultLanguage ? null : $defaultLanguage->{MultilingualMigration::PRIMARY_KEY_NAME}
        );

        if ($field !== null && (clone $defaultTranslate)->where($field, '!=', '')->whereNotNull($field)->count() == 0) {
            // An alternative translate in any language. It is a new query, without the default language condition.
            $result = $this->translateList()->where($field, '!=', '')->whereNotNull($field)->first();

            return empty($result) ? $ifNotExistsValue : $result->{$field};
        }

        return $field === null ? $defaultTranslate->first() : $defaultTranslate->first()->{$field};
    }

    /**
     * Save all translations after main model saved.
     * It is the "boot" method of the trait, so a model can have its own "booted()" method.
     * @return void
     */
    protected static function bootMultilingualModelTrait()
    {
        static::saved(function($model) {
            /* @var static $model */
            if (empty($model->tmpTranslateStorage)) {
                return;
            }

            $languageMap = $model->languageMap();

            foreach ($model->tmpTranslateStorage as $lang => $fields) {
                $keys = [
                    $model->keyToMainModel() => $model->{MultilingualMigration::PRIMARY_KEY_NAME},
                    MultilingualMigration::keyToLanguageTable() => $languageMap[$lang]
                ];

                $translateModelQuery = forward_static_call_array([$model::translateModelClass(), 'where'], [$keys]);

                // Not by the count of updated rows: MySQL returns 0, if the values are the same.
                if ($translateModelQuery->exists()) {
                    $translateModelQuery->update($fields);
                } else {
                    forward_static_call_array([$model::translateModelClass(), 'create'], [array_merge($fields, $keys)]);
                }
            }

            // The translates are saved: do not save them again with the next save() and do not use old loaded ones.
            $model->tmpTranslateStorage = [];
            $model->unsetRelation('translateList');
        });
    }

    /**
     * Check for multi-language mode of field.
     * @param string $name name of field to be checked.
     * @return boolean
     */
    protected function isMultiLanguageField($name): bool
    {
        if (false === strpos($name, '_')) {
            return false;
        }

        $nameArray = explode('_', $name);
        $lang = array_pop($nameArray);

        if (null === $lang) {
            return false;
        }

        return array_key_exists($lang, $this->languageMap());
    }

    /**
     * Languages of the application: [short_name => id].
     * @return array
     */
    protected function languageMap(): array
    {
        if (null === $this->tmpLanguageMap) {
            $this->tmpLanguageMap = Language::pluck(MultilingualMigration::PRIMARY_KEY_NAME, 'short_name')->all();
        }

        return $this->tmpLanguageMap;
    }

    /**
     * Check for timestamp fields, which Laravel sets itself: created_at, updated_at and deleted_at of soft deletes.
     * @param string $name
     * @return bool
     */
    protected function isTimestampField($name): bool
    {
        /* @var Model $this */
        $fields = [$this->getCreatedAtColumn(), $this->getUpdatedAtColumn()];

        if (method_exists($this, 'getDeletedAtColumn')) {
            $fields[] = $this->getDeletedAtColumn();
        }

        return in_array($name, $fields, true);
    }
}
