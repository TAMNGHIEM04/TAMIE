@if (auth()->user()?->role === 'admin')
    <nav class="{{ ($sidebar ?? false) ? 'admin-navigation' : 'dropdown' }}" aria-label="Quản trị">
        <button class="{{ ($sidebar ?? false) ? 'admin-toggle' : 'btn btn-outline-dark btn-sm dropdown-toggle' }}"
                type="button"
                id="tamie-admin-menu"
                @if ($sidebar ?? false)
                    data-bs-toggle="collapse" data-bs-target="#tamie-admin-links"
                    aria-controls="tamie-admin-links" aria-expanded="true"
                @else
                    data-bs-toggle="dropdown" aria-expanded="false"
                @endif>
            Quản trị
        </button>

        <ul id="tamie-admin-links"
            class="{{ ($sidebar ?? false) ? 'admin-links collapse show' : 'dropdown-menu dropdown-menu-end' }}"
            aria-labelledby="tamie-admin-menu">
            <li>
                <a href="{{ route('admin.products.index') }}"
                   class="dropdown-item @if (request()->routeIs('admin.products.*')) active @endif">
                    Sản phẩm
                </a>
            </li>
            <li>
                <a href="{{ route('admin.stock-receipts.index') }}"
                   class="dropdown-item @if (request()->routeIs('admin.stock-receipts.*')) active @endif">
                    Lịch sử nhập hàng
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
                    Thống kê doanh thu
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
    </nav>
@endif
