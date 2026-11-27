<?php namespace Rdnk\MediaContents\Components;

use Cms\Classes\ComponentBase;
use Cms\Classes\Page as CmsPage;
use Cms\Classes\Theme;
use RainLab\Pages\Classes\PageList as StaticPageList;

use Rdnk\MediaContents\Models\ContentsImages;
use RainLab\Blog\Models\Post as BlogPost;
use RainLab\Blog\Models\Category as BlogCategory;


class FullImage extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name'        => 'FullImage Component',
            'description' => 'No description provided yet...'
        ];
    }

    public $page_depend = false;
    public $static_page_depend = true;
    public $post_depend = false;
    public $category_depend = false;
    public $hide_xs = true;

    public function onRun()
    {
        $fullfilled = false;

        $this->hide_xs = $this->property('hide_xs');
        $this->post_depend = $this->property('postDepend');
        if($this->post_depend) {
            $post_slug = $this->property('postSlug');
            $fullfilled = $this->loadByPostSlug($post_slug);
        }

        if($fullfilled === false) {
            $this->category_depend = $this->property('categoryDepend');
            if($this->category_depend) {
                $category_slug = $this->property('categorySlug');
                $fullfilled = $this->loadByCategorySlug($category_slug);
            }
        }

        if($fullfilled === false) {
            $this->page_depend = $this->property('pageDepend');
            if($this->page_depend) {
                $page_name = $this->property('pageName');
                $fullfilled = $this->loadByPageName($page_name);
            }
        }


        if($fullfilled === false) {
            $this->static_page_depend = $this->property('staticPageDepend');
            if($this->static_page_depend) {
                $fullfilled = $this->loadByStaticPageUrl();
            }
        }


    }

    public function loadByPageName($page_name) {
        $content = ContentsImages::loadContents(['page_name'=>$page_name, 'published'=>true, 'is_banner'=>true])->first();
        return  $this->fulfillPage($content);
    }

    public function loadByStaticPageUrl() {
        $url = $this->controller->getRouter()->getUrl();
        $content = ContentsImages::loadContents(['static_page_url'=>$url, 'published'=>true, 'is_banner'=>true])->first();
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

        $content = ContentsImages::loadContents(['post_id'=>$post->id, 'published'=>true,'is_banner'=>true])->first();
        if(empty($content)) {
            $content = ContentsImages::loadContents(['post_id'=>null, 'categories_ids'=>$categories, 'published'=>true, 'is_banner'=>true])->first();    
        }

        return $this->fulfillPage($content);

    }

    public function loadByCategorySlug($category_slug) {

        $category = new BlogCategory;

        $category = $category->isClassExtendedWith('RainLab.Translate.Behaviors.TranslatableModel')
            ? $category->transWhere('slug', $category_slug)
            : $category->where('slug', $category_slug);

        $category = $category->first();

        $categories = [$category->id];

        $content = ContentsImages::loadContents(['post_id'=>null, 'categories_ids'=>$categories, 'published'=>true, 'is_banner'=>true])->first();    

        return $this->fulfillPage($content);
    }

    public function fulfillPage($content) {
        // Choose image
        if(!empty($content) && is_object($content)) {
            $images = $content->images;

            $min = 0;
            $max = $images->count() - 1;
            
            $rand = rand($min, $max);
            
            $image = $images->get($rand);

            $this->page['image'] = $image;
            $this->page['hide_xs'] = $this->hide_xs;
            
            return true;
        } else {
            $this->page['image'] = false;
            $this->page['hide_xs'] = $this->hide_xs;
            return false;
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

            'staticPageDepend' => [
                'title' => 'Czy zależne od strony statycznej',
                'description' => '',
                'default' => false,
                'type' => 'checkbox',
            ],

            'pageName' => [
                'title' => 'Aktualny URL strony',
                'description' => '',
                'default' => '',
                'type' => 'string'
            ],

            'hide_xs' => [
                'title' => 'Czy pokazywać na mobile(xs)',
                'description' => '',
                'default' => true,
                'type' => 'checkbox',
            ],            

        ];
    }
}
