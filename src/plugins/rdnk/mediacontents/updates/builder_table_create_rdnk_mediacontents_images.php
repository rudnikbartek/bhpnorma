<?php namespace Rdnk\MediaContents\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateRdnkMediacontentsImages extends Migration
{
    public function up()
    {
        Schema::create('rdnk_mediacontents_images', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('name');
            $table->text('description');
            $table->boolean('published');
            $table->timestamp('published_at');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('rdnk_mediacontents_images');
    }
}
