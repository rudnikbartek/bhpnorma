<?php namespace Rdnk\MediaContents\Models;

use Cms\Classes\Theme;
use Model;
use Cms\Classes\Page;
use Carbon\Carbon;
use RainLab\Blog\Models\Post as BlogPost;
use RainLab\Pages\Classes\PageList as StaticPageList;

/**
 * Model
 */
class ContentsImages extends Model
{
    use \October\Rain\Database\Traits\Validation;
    
    /*
     * Disable timestamps by default.
     * Remove this line if timestamps are defined in the database table.
     */
    public $timestamps = false;

    /*
     * Validation
     */
    public $rules = [
    ];


    protected $jsonable = ['pages', 'static_pages'];
    /**
     * @var string The database table used by the model.
     */
    public $table = 'rdnk_mediacontents_images';


    public $belongsToMany = [
        'categories' => ['Rainlab\Blog\Models\Category', 'table'=>'rdnk_mediacontents_category_images', 'key' => 'image_id', 'otherKey' => 'category_id'],    
        'posts' => ['Rainlab\Blog\Models\Post', 'table'=>'rdnk_mediacontents_post_images', 'key' => 'image_id', 'otherKey' => 'post_id'],
    ];

    public $attachMany = [
        'images' => 'System\Models\File'
    ];



    public function getPagesOptions() {
        $pages = Page::all();
        $pages_array = [];

        foreach ($pages as $page) {
            $pages_array[$page->baseFileName] = $page->title; 
        }


        return $pages_array;
    }

    public function getStaticPagesOptions() {
        $theme = Theme::getEditTheme();
        $pageList = new StaticPageList($theme);
        $static_pages = $pageList->getPageTree(true);

        $pages_array = [];

        foreach ($static_pages as $page) {
            $url = $page->page->attributes['viewBag']['url'];
            $url = substr($url, 1);
            $title = $page->page->attributes['viewBag']['title'];
            $pages_array[$url] = $title;
        }

        return $pages_array;
    }

    public function scopeIsPublished($query)
    {
        return $query
            ->whereNotNull('published')
            ->where('published', true)
            ->whereNotNull('published_from')
            ->where('published_from', '<', Carbon::now())
            ->whereNotNull('published_to')
            ->where('published_to', '>', Carbon::now());
    }

    public function scopeFilterByPageName($query, $page_name) {
        return $query
            -> whereNotNull('is_page')
            -> where('is_page', true)
            -> whereNotNull('pages')
            -> searchWhere('"'.$page_name.'"', ['pages']);
    }

    public function scopeFilterByStaticPageUrl($query, $static_page_url) {
        return $query
            -> whereNotNull('is_page')
            -> where('is_static_page', true)
            -> whereNotNull('static_pages')
            -> searchWhere('"'.$static_page_url.'"', ['static_pages']);
    }

    public function scopeIsBanner($query) {
        return $query
            -> whereNotNull('is_banner')
            -> where('is_banner', true);
    }


    public function scopeIsBox($query) {
        return $query
            -> whereNotNull('is_box')
            -> where('is_box', true);
    }

    public function scopeFilterByPostId($query, $post_id) {

        $query->whereHas('posts', function($q) use ($post_id) {
            $q->whereIn('post_id', [$post_id]);
        });

        return $query;
    }

    public function scopeFilterByCategoriesIds($query, $categories_id) {
        
        $query->whereHas('categories', function($q) use ($categories_id) {
            $q->whereIn('category_id', $categories_id);
        });

        return $query;
    }

    public function scopeLoadContents($query, $options) {

        extract(array_merge([
            'is_banner' => null,
            'is_box' => null,
            'post' => null,
            'category'   => null,
            'page_name'     => null,
            'published'  => true,
            'random'    => true,
            'post_id'=> null,
            'categories_ids'=>null,
            'static_page_url'=>null
        ], $options));

        if($published) {
            $query->isPublished();
        }

        if($is_box) {
            $query->isBox();
        }

        if($is_banner) {
            $query->isBanner();
        }

        if($page_name) {
            $query->filterByPageName($page_name);
        }

        if($static_page_url) {
            $query->filterByStaticPageUrl($static_page_url);
        }

        if($random) {
            // SQLite nie zna RAND(), ma RANDOM().
            $query->orderByRaw(\Db::connection()->getDriverName() === 'sqlite' ? "RANDOM()" : "RAND()");
        }

        if($post_id) {
            $query->filterByPostId($post_id);
        }

        if(!empty($categories_ids)) {
            $query->filterByCategoriesIds($categories_ids);
        }

        return $query;
    }
}