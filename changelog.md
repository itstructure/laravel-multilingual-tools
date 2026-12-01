### CHANGE LOG:

**2.1.0 December 2, 2026**
- Fix default language: saving the default language (for example a name change) reset its own `default` to 0, a language with a smaller id could not become default.
- Fix `defaultTranslate()`: an alternative translate from another language was never found, if the default language value is empty.
- Fix `created_at` and `updated_at` of main models: they were not filled, if they are not in `$fillable`.
- Fix reading of translates: the `language()` relation in a translate model is not needed now, as README says.
- Fix: a model with its own `booted()` method did not save translates. The trait uses `bootMultilingualModelTrait()` now.
- Fix: saving the same translate values twice could fail with a duplicate key error on MySQL.
- Fix: a custom query on `translateList()` changed results of `$model->title_en` and other translate fields.
- Fix `MultSeeder`: it worked only with MySQL. Also the locale of English is `en-US` now.
- Less database queries: languages are read once for a model object, translates loaded by `with('translateList')` are used without new queries.
- Remove wrong `classmap` section from `composer.json`.
- Add tests (PHPUnit, Orchestra Testbench) and GitHub Actions for PHP 7.3 ... 8.5 and Laravel 8 ... 13.
- Update Composer installer hash for Scrutinizer.
- Update README: tests section, list of entries with translates, small fixes in examples.

**2.0.7 November 7, 2026**
- Add support for Laravel 13. Solve issue for php 8.4+ when implicitly marking parameter as nullable is deprecated.

**2.0.6 March 2, 2025**
- Add support for Laravel 12

**2.0.5 March 31, 2024**
- Add support for Laravel 10 and 11

**2.0.4 January 26, 2023:**
- Upgrade copyright year.

**2.0.3 March 9, 2022:**
- Update descriptions.

**2.0.2 April 22, 2021:**
- Add scrutinizer build option.

**2.0.1 February 23, 2021:**
- Upgrade copyright year.

**2.0.0 September 10, 2020:**
- Set compatibility for Laravel 8.

**1.0.2 September 10, 2020:**
- Comment about compatibility with Laravel 7.

**1.0.1 September 3, 2020:**
- Small code fixes.

**1.0.0 September 3, 2020:**
- Create package.
