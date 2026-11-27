<?php namespace Rdnk\MediaContents\Components;

use Cms\Classes\ComponentBase;
use Rdnk\MediaContents\Models\ContentsImages;
use RainLab\Blog\Models\Post as BlogPost;

class FourBox extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name'        => 'FourBox Component',
            'description' => 'No description provided yet...'
        ];
    }

    public $page_depend = false;
    public $static_page_depend = false;
    public $post_depend = false;

    public function onRun()
    {

        $this->page_depend = $this->property('pageDepend');
        if($this->page_depend) {
            $page_name = $this->property('pageName');
            $this->loadByPageName($page_name);
        }

        $this->post_depend = $this->property('postDepend');
        if($this->post_depend) {
            $post_slug = $this->property('postSlug');
            $this->loadByPostSlug($post_slug);
        }

        $this->static_page_depend = $this->property('staticPageDepend');
        if($this->static_page_depend) {
            if($this->static_page_depend) {
                $fullfilled = $this->loadByStaticPageUrl();
            }
        }

    }

    public function loadByPageName($page_name) {
        $content = ContentsImages::loadContents(['page_name'=>$page_name, 'published'=>true, 'is_box'=>true])->first();
        $this->fulfillPage($content);
    }


    public function loadByStaticPageUrl() {
        $url = $this->controller->getRouter()->getUrl();
        $content = ContentsImages::loadContents(['static_page_url'=>$url, 'published'=>true, 'is_box'=>true])->first();

        return $this->fulfillPage($content);
    }


    public function loadByPostSlug($post_slug) {

        $post = new BlogPost;

        $post = $post->isClassExtendedWith('RainLab.Translate.Behaviors.TranslatableModel')
            ? $post->transWhere('slug', $post_slug)
            : $post->where('slug', $post_slug);

        $post = $post->isPublished()->first();

        $categories = [];
        foreach ($post->categories as $category) {
            $categories[] = $category->id;
        };

        $content = ContentsImages::loadContents(['post_id'=>$post->id, 'published'=>true,'is_box'=>true])->first();
        if(empty($content)) {
            $content = ContentsImages::loadContents(['post_id'=>null, 'categories_ids'=>$categories, 'published'=>true, 'is_box'=>true])->first();    
        }

        $this->fulfillPage($content);

    }

    public function fulfillPage($content) {
                // Choose image
        if(!empty($content) && is_object($content)) {
            $images = $content->images;
            $this->page['images'] = $images;
        } else {
            $this->page['images'] = false;
        }
    } 


    public function defineProperties()
    {
        return [
            'categoryDepend' => [
                'title' => 'Czy zależne od kategorii',
                'description' => '',
                'default' => false,
                'type' => 'checkbox',
            ],

            'categorySlug' => [
                 'title'             => 'Slug kategorii',
                 'description'       => '',
                 'default'           => ':slug',
                 'type'              => 'string',
            ],

            'postDepend' => [
                'title' => 'Czy zależne od postu',
                'description' => '',
                'default' => false,
                'type' => 'checkbox',
            ],

            'postSlug' => [
                 'title'             => 'Slug postu',
                 'description'       => '',
                 'default'           => ':slug',
                 'type'              => 'string',
            ],


            'pageDepend' => [
                'title' => 'Czy zależne od strony',
                'description' => '',
                'default' => false,
                'type' => 'checkbox',
            ],

            'pageName' => [
                'title' => 'Aktualny URL strony',
                'description' => '',
                'default' => '',
                'type' => 'string'
            ]

        ];
    }
}
