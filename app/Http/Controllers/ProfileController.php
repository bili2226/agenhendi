<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', [
            'user' => Auth::user(),
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$/', 'confirmed'],
            'avatar_cropped' => ['nullable', 'string'],
        ], [
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.regex' => 'Kata sandi harus kombinasi huruf dan angka saja (minimal 8 karakter).',
        ]);

        $data = [
            'name' => $validated['name'],
            'username' => $validated['username'] ?? $user->username,
            'email' => $validated['email'],
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        if (!empty($validated['avatar_cropped']) && str_starts_with($validated['avatar_cropped'], 'data:image/')) {
            [$meta, $content] = explode(',', $validated['avatar_cropped'], 2);
            $decoded = base64_decode($content);

            if ($decoded !== false) {
                $ext = str_contains($meta, 'png') ? 'png' : 'jpg';
                $filename = 'avatars/user-' . $user->id . '-' . time() . '.' . $ext;
                Storage::disk('public')->put($filename, $decoded);

                if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                    Storage::disk('public')->delete($user->avatar);
                }

                $data['avatar'] = $filename;
            }
        }

        $user->update($data);

        return redirect()->route('profile.edit')
            ->with('success', 'Profil akun berhasil diperbarui.');
    }
}
