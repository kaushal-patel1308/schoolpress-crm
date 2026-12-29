<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\DemoDataService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::allKeyed();

        return Inertia::render('Admin/Settings/Index', [
            'formSettings' => $settings,
            'logoUrl'      => !empty($settings['site_logo']) ? asset($settings['site_logo']) : null,
            'faviconUrl'   => !empty($settings['site_favicon']) ? asset($settings['site_favicon']) : null,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'school_name'             => ['required', 'string', 'max:150'],
            'school_slogan'           => ['nullable', 'string', 'max:255'],
            'academic_mode'           => ['required', 'in:class_and_subject,class_only,subject_only,hybrid'],
            'attendance_mode'         => ['required', 'in:daily,per_subject,both'],
            'enable_public_website'   => ['required', 'in:0,1'],
            'website_hero_title'      => ['nullable', 'string', 'max:255'],
            'website_hero_subtitle'   => ['nullable', 'string', 'max:500'],
            'website_about_text'      => ['nullable', 'string', 'max:3000'],
            'website_contact_email'   => ['nullable', 'email', 'max:150'],
            'website_contact_phone'   => ['nullable', 'string', 'max:50'],
            'website_contact_address' => ['nullable', 'string', 'max:255'],
            'site_logo'               => ['nullable', 'file', 'extensions:jpg,jpeg,png,gif,webp,svg', 'max:4096'],
            'site_favicon'            => ['nullable', 'file', 'extensions:ico,png,svg,jpg,jpeg,webp', 'max:2048'],
            'remove_logo'             => ['nullable', 'boolean'],
            'remove_favicon'          => ['nullable', 'boolean'],
        ]);

        foreach (['site_logo', 'site_favicon', 'remove_logo', 'remove_favicon'] as $skipKey) {
            unset($data[$skipKey]);
        }

        foreach ($data as $key => $value) {
            Setting::setValue($key, $value ?? '');
        }

        if ($request->boolean('remove_logo')) {
            $this->deleteBrandingFile(Setting::getValue('site_logo'));
            Setting::setValue('site_logo', '');
        }
        if ($request->hasFile('site_logo')) {
            $this->deleteBrandingFile(Setting::getValue('site_logo'));
            $path = $this->storeBrandingFile($request->file('site_logo'), 'logo');
            Setting::setValue('site_logo', $path);
        }

        if ($request->boolean('remove_favicon')) {
            $this->deleteBrandingFile(Setting::getValue('site_favicon'));
            Setting::setValue('site_favicon', '');
        }
        if ($request->hasFile('site_favicon')) {
            $this->deleteBrandingFile(Setting::getValue('site_favicon'));
            $path = $this->storeBrandingFile($request->file('site_favicon'), 'favicon');
            Setting::setValue('site_favicon', $path);
        }

        return back()->with('success', 'System and website settings saved successfully.');
    }

    private function storeBrandingFile(\Illuminate\Http\UploadedFile $file, string $prefix): string
    {
        $dest = public_path('uploads/branding');
        if (!is_dir($dest)) {
            mkdir($dest, 0755, true);
        }

        $ext      = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = $prefix . '-' . now()->format('YmdHis') . '-' . \Illuminate\Support\Str::random(6) . '.' . $ext;
        $file->move($dest, $filename);

        return 'uploads/branding/' . $filename;
    }

    private function deleteBrandingFile(?string $relativePath): void
    {
        if (empty($relativePath)) {
            return;
        }
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (!str_starts_with($clean, 'uploads/branding/')) {
            return;
        }
        $fullPath = public_path($clean);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public function loadDemoData(Request $request, DemoDataService $demo)
    {
        $counts = $demo->loadDemoData($request->user()->id);

        return back()->with(
            'success',
            "Demo data populated! Ready across all menus ({$counts['students']} students, {$counts['instructors']} instructors, {$counts['classes']} classes, {$counts['subjects']} subjects, {$counts['exams']} exams, {$counts['payment_files']} payment receipts)."
        );
    }

    public function resetDemoData(Request $request, DemoDataService $demo)
    {
        $demo->resetToCleanState($request->user()->id);

        return back()->with('success', 'Portal data reset cleanly (Super Admin account and system settings preserved).');
    }
}
