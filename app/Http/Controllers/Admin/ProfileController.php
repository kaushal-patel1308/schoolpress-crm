<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->load([
            'roles:id,name',
            'studentProfile',
            'teacherProfile',
            'enrollments.schoolClass:id,name',
            'enrollments.subject:id,name',
            'children:id,name,email',
            'parents:id,name,email',
        ]);

        return Inertia::render('Admin/Profile/Show', [
            'profile' => $user,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'first_name'    => ['required', 'string', 'max:100'],
            'last_name'     => ['required', 'string', 'max:100'],
            'email'         => ['required', 'email', 'unique:users,email,' . $user->id],
            'phone'         => ['nullable', 'string', 'max:40'],
            'gender'        => ['nullable', 'string', 'max:20'],
            'dob'           => ['nullable', 'date'],
            'address'       => ['nullable', 'string', 'max:255'],
            'city'          => ['nullable', 'string', 'max:80'],
            'country'       => ['nullable', 'string', 'max:80'],
            'zipcode'       => ['nullable', 'string', 'max:20'],
            'qualification' => ['nullable', 'string', 'max:150'],
            'position'      => ['nullable', 'string', 'max:120'],
        ]);

        $user->update([
            'name'       => trim($data['first_name'] . ' ' . $data['last_name']),
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
            'email'      => $data['email'],
            'phone'      => $data['phone'] ?? null,
        ]);

        if ($user->hasRole('Student')) {
            $user->studentProfile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'gender'  => $data['gender'] ?? null,
                    'dob'     => $data['dob'] ?? null,
                    'address' => $data['address'] ?? null,
                    'city'    => $data['city'] ?? null,
                    'country' => $data['country'] ?? null,
                    'zipcode' => $data['zipcode'] ?? null,
                ]
            );
        } elseif ($user->teacherProfile || !$user->hasAnyRole(['Student', 'Parent'])) {
            $user->teacherProfile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'gender'        => $data['gender'] ?? null,
                    'dob'           => $data['dob'] ?? null,
                    'address'       => $data['address'] ?? null,
                    'city'          => $data['city'] ?? null,
                    'country'       => $data['country'] ?? null,
                    'zipcode'       => $data['zipcode'] ?? null,
                    'qualification' => $data['qualification'] ?? null,
                    'position'      => $data['position'] ?? null,
                ]
            );
        }

        return back()->with('success', 'Your profile has been updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', 'Password changed successfully.');
    }
}
