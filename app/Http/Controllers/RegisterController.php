<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Hãy nhập họ tên.',
            'name.string' => 'Họ tên phải là văn bản.',
            'name.max' => 'Họ tên tối đa 255 ký tự.',
            'email.required' => 'Hãy nhập email.',
            'email.email' => 'Email chưa đúng định dạng.',
            'email.max' => 'Email tối đa 255 ký tự.',
            'email.unique' => 'Email này đã được sử dụng.',
            'password.required' => 'Hãy nhập mật khẩu.',
            'password.string' => 'Mật khẩu phải là văn bản.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        return redirect('/register')->with('success', 'Đăng ký thành công.');
    }
}
