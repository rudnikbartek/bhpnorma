<?php namespace Rdnk\MediaContents\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateRdnkMediacontentsImages extends Migration
{
    public function up()
    {
        Schema::table('rdnk_mediacontents_images', function($table)
        {
            $table->boolean('is_category');
            $table->boolean('is_main');
            $table->string('main_type');
            $table->increments('id')->unsigned(false)->change();
        });
    }
    
    public function down()
    {
        Schema::table('rdnk_mediacontents_images', function($table)
        {
            $table->dropColumn('is_category');
            $table->dropColumn('is_main');
            $table->dropColumn('main_type');
            $table->increments('id')->unsigned()->change();
        });
    }
}
