<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'is_homepage',
        'show_in_nav',
        'nav_order',
        'is_published',
        'meta_description',
        'html_content',
        'css_content',
        'gjs_components',
        'gjs_styles',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_homepage'  => 'boolean',
        'show_in_nav'  => 'boolean',
        'is_published' => 'boolean',
        'nav_order'    => 'integer',
    ];
}
