<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Page;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Subject;

class WebsiteController extends Controller
{
    public function home()
    {
        $settings = Setting::allKeyed();

        if (($settings['enable_public_website'] ?? '1') !== '1') {
            return auth()->check()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('admin.login');
        }

        $homePage = Page::where('is_homepage', true)->where('is_published', true)->first();
        if ($homePage) {
            $navPages = Page::where('is_published', true)->where('show_in_nav', true)->orderBy('nav_order')->orderBy('id')->get(['id', 'title', 'slug', 'is_homepage']);
            return view('website.page', [
                'page'     => $homePage,
                'settings' => $settings,
                'navPages' => $navPages,
            ]);
        }

        $classes = SchoolClass::query()->where('is_active', true)->withCount('subjects')->orderBy('name')->take(6)->get();
        $subjects = Subject::query()->where('is_active', true)->orderBy('name')->take(8)->get();
        $publicEvents = Event::query()->where('is_public', true)->where('end_at', '>=', now())->orderBy('start_at')->take(4)->get();

        return view('website.home', compact('settings', 'classes', 'subjects', 'publicEvents'));
    }

    public function show(string $slug)
    {
        $settings = Setting::allKeyed();

        if (($settings['enable_public_website'] ?? '1') !== '1') {
            return auth()->check()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('admin.login');
        }

        $page = Page::where('slug', $slug)->where('is_published', true)->firstOrFail();
        $navPages = Page::where('is_published', true)->where('show_in_nav', true)->orderBy('nav_order')->orderBy('id')->get(['id', 'title', 'slug', 'is_homepage']);

        return view('website.page', compact('page', 'settings', 'navPages'));
    }
}
