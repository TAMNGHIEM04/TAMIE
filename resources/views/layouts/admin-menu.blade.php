@if (auth()->user()?->role === 'admin')
    <div class="dropdown">
        <button class="btn btn-outline-dark btn-sm dropdown-toggle"
                type="button"
                id="tamie-admin-menu"
                data-bs-toggle="dropdown"
                aria-expanded="false">
            Quản trị
        </button>

        <ul class="dropdown-menu dropdown-menu-end shadow-sm"
            aria-labelledby="tamie-admin-menu">
            <li>
                <a href="{{ route('admin.products.index') }}"
                   class="dropdown-item @if (request()->routeIs('admin.products.*')) active @endif">
                    Sản phẩm
                </a>
            </li>
            <li>
                <a href="{{ route('admin.categories.index') }}"
                   class="dropdown-item @if (request()->routeIs('admin.categories.*')) active @endif">
                    Danh mục
                </a>
            </li>
            <li>
                <a href="{{ route('admin.orders.index') }}"
                   class="dropdown-item @if (request()->routeIs('admin.orders.*')) active @endif">
                    Đơn hàng
                </a>
            </li>
            <li>
                <a href="{{ route('admin.customers.index') }}"
                   class="dropdown-item @if (request()->routeIs('admin.customers.*')) active @endif">
                    Khách hàng
                </a>
            </li>
            <li>
                <a href="{{ route('admin.revenue.index') }}"
                   class="dropdown-item @if (request()->routeIs('admin.revenue.*')) active @endif">
                    Doanh thu
                </a>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li>
                <a href="{{ route('admin.reviews.index') }}"
                   class="dropdown-item @if (request()->routeIs('admin.reviews.*')) active @endif">
                    Đánh giá
                </a>
            </li>
            <li>
                <a href="{{ route('admin.chat.index') }}"
                   class="dropdown-item @if (request()->routeIs('admin.chat.*')) active @endif">
                    Tin nhắn
                </a>
            </li>
        </ul>
    </div>
@endif