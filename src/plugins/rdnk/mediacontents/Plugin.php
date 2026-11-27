<?php namespace Rdnk\MediaContents;

use System\Classes\PluginBase;

class Plugin extends PluginBase
{
    public function registerComponents()
    {
    	return ['Rdnk\MediaContents\Components\FullImage' => 'FullImage',
    			'Rdnk\MediaContents\Components\FourBox' => 'FourBox'
    	];
    }

    public function registerSettings()
    {
    }
}
