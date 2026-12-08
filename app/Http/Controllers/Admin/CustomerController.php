<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $keyword = $request->string('q')->trim()->value();

        $customers = User::query()
            ->select('id', 'name', 'email', 'created_at')
            ->where('role', 'customer')
            ->when($keyword !== '', function ($query) use ($keyword) {
                $search = '%' . $keyword . '%';

                $query->where(function ($fields) use ($search) {
                    $fields->where('name', 'like', $search)
                        ->orWhere('email', 'like', $search);
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'keyword' => $keyword,
        ]);
    }
}