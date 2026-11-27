<?php namespace Rdnk\MediaContents\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateRdnkMediacontentsCategoryImages extends Migration
{
    public function up()
    {
        Schema::create('rdnk_mediacontents_category_images', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('category_id');
            $table->integer('image_id');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('rdnk_mediacontents_category_images');
    }
}
