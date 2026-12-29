<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PageBuilderController extends Controller
{
    public function index()
    {
        $pages = Page::orderBy('nav_order')->orderBy('id')->get();

        return Inertia::render('Admin/Pages/Index', [
            'pages' => $pages,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'            => ['required', 'string', 'max:200'],
            'slug'             => ['nullable', 'string', 'max:160'],
            'is_homepage'      => ['boolean'],
            'show_in_nav'      => ['boolean'],
            'nav_order'        => ['nullable', 'integer'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ]);

        $baseSlug = Str::slug($data['slug'] ?: $data['title']) ?: 'page';
        $slug = $baseSlug;
        $counter = 2;
        while (Page::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        if (!empty($data['is_homepage'])) {
            Page::where('is_homepage', true)->update(['is_homepage' => false]);
        }

        $page = Page::create([
            'title'            => $data['title'],
            'slug'             => $slug,
            'is_homepage'      => !empty($data['is_homepage']),
            'show_in_nav'      => $request->boolean('show_in_nav', true),
            'nav_order'        => $data['nav_order'] ?? (Page::max('nav_order') + 1),
            'is_published'     => true,
            'meta_description' => $data['meta_description'] ?? null,
            'html_content'     => '<section style="padding:64px 24px;background:#ffffff;"><div style="max-width:1100px;margin:0 auto;"><h1 style="font-size:36px;font-weight:800;color:#0f172a;margin:0 0 12px 0;">' . e($data['title']) . '</h1><p style="font-size:16px;color:#475569;line-height:1.7;">Drag and drop blocks from the panel to design this page visually.</p></div></section>',
            'css_content'      => '',
            'created_by'       => $request->user()->id,
            'updated_by'       => $request->user()->id,
        ]);

        return redirect()->route('admin.pages.edit', $page)->with('success', "Page \"{$page->title}\" created. Design it visually below!");
    }

    public function edit(Page $page)
    {
        return Inertia::render('Admin/Pages/Builder', [
            'pageItem' => $page,
        ]);
    }

    public function update(Request $request, Page $page)
    {
        $data = $request->validate([
            'title'            => ['required', 'string', 'max:200'],
            'slug'             => ['required', 'string', 'max:160', 'unique:pages,slug,' . $page->id],
            'is_homepage'      => ['boolean'],
            'show_in_nav'      => ['boolean'],
            'nav_order'        => ['nullable', 'integer'],
            'is_published'     => ['boolean'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'html_content'     => ['nullable', 'string'],
            'css_content'      => ['nullable', 'string'],
            'gjs_components'   => ['nullable', 'string'],
            'gjs_styles'       => ['nullable', 'string'],
        ]);

        $isHome = $request->boolean('is_homepage', $page->is_homepage);
        if ($isHome && !$page->is_homepage) {
            Page::where('id', '!=', $page->id)->where('is_homepage', true)->update(['is_homepage' => false]);
        }

        $page->update([
            'title'            => $data['title'],
            'slug'             => Str::slug($data['slug']) ?: $page->slug,
            'is_homepage'      => $isHome,
            'show_in_nav'      => $request->boolean('show_in_nav', $page->show_in_nav),
            'nav_order'        => $data['nav_order'] ?? $page->nav_order,
            'is_published'     => $request->boolean('is_published', $page->is_published),
            'meta_description' => $data['meta_description'] ?? null,
            'html_content'     => $data['html_content'] ?? $page->html_content,
            'css_content'      => $data['css_content'] ?? $page->css_content,
            'gjs_components'   => $data['gjs_components'] ?? $page->gjs_components,
            'gjs_styles'       => $data['gjs_styles'] ?? $page->gjs_styles,
            'updated_by'       => $request->user()->id,
        ]);

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'message' => "Page \"{$page->title}\" saved cleanly!",
                'page'    => $page->fresh(),
            ]);
        }

        return back()->with('success', "Page \"{$page->title}\" saved.");
    }

    public function uploadAsset(Request $request, Page $page)
    {
        $files = $request->file('files');
        if (!$files) {
            return response()->json(['data' => []], 422);
        }

        $files = is_array($files) ? $files : [$files];
        $urls  = [];
        $dest  = public_path('uploads/pages');
        if (!is_dir($dest)) {
            mkdir($dest, 0755, true);
        }

        foreach ($files as $file) {
            if (!$file->isValid()) {
                continue;
            }
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) {
                continue;
            }
            $filename = 'page-' . $page->id . '-' . now()->format('YmdHis') . '-' . Str::random(5) . '.' . $ext;
            $file->move($dest, $filename);
            $urls[] = asset('uploads/pages/' . $filename);
        }

        return response()->json(['data' => $urls]);
    }

    public function destroy(Page $page)
    {
        $page->delete();
        return back()->with('success', 'Page deleted.');
    }
}
