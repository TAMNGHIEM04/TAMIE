<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        return view('account.show', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        abort_unless($user->role === 'customer', 403);

        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:255'],
        ], [
            'name.required' => 'Hãy nhập họ tên.',
            'name.max' => 'Họ tên không được vượt quá 255 ký tự.',
        ]);

        $user->name = $data['name'];
        $user->save();

        return redirect()->route('account.show')
            ->with('profile_success', 'Đã cập nhật họ tên.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validateWithBag('passwordChange', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Hãy nhập mật khẩu hiện tại.',
            'current_password.current_password' => 'Mật khẩu hiện tại chưa đúng.',
            'password.required' => 'Hãy nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới chưa khớp.',
        ]);

        $user = $request->user();
        $user->password = Hash::make($data['password']);
        $user->save();

        $request->session()->regenerate();

        return redirect()->route('account.show')
            ->with('password_success', 'Đã đổi mật khẩu.');
    }
}