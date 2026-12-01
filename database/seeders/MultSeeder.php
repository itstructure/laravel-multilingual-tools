<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Class MultSeeder
 *
 * @package Database\Seeders
 *
 * @author Andrey Girnik <girnikandrey@gmail.com>
 */
class MultSeeder extends Seeder
{
    /**
     * Insert a new entry in to the languages table.
     * @return void
     */
    public function run()
    {
        // Query builder, not raw SQL: it works with MySQL, PostgreSQL, SQLite and SQL Server.
        DB::table('languages')->insert([
            'locale' => 'en-US',
            'short_name' => 'en',
            'name' => 'English',
            'default' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
