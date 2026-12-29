<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();
        $settings = [];
        try {
            $settings = Setting::allKeyed();
        } catch (\Throwable $e) {
            $settings = [];
        }

        return [
            ...parent::share($request),
            'base_url' => rtrim(url('/'), '/'),
            'auth' => [
                'user' => $user ? [
                    'id'          => $user->id,
                    'name'        => $user->name,
                    'username'    => $user->username,
                    'email'       => $user->email,
                    'phone'       => $user->phone,
                    'roles'       => $user->getRoleNames()->values()->all(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                ] : null,
            ],
            'settings' => [
                'school_name'           => $settings['school_name'] ?? 'Intranet SAME-PARIS',
                'school_slogan'         => $settings['school_slogan'] ?? '',
                'academic_mode'         => $settings['academic_mode'] ?? 'class_and_subject',
                'attendance_mode'       => $settings['attendance_mode'] ?? 'both',
                'enable_public_website' => ($settings['enable_public_website'] ?? '1') === '1',
                'logo_url'              => !empty($settings['site_logo']) ? asset($settings['site_logo']) : null,
                'favicon_url'           => !empty($settings['site_favicon']) ? asset($settings['site_favicon']) : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
