@extends('layouts.store')

@section('title', 'Chuyển khoản QR | TAMIE')
@section('main-class', 'transfer-page')

@section('content')
    <h1>Chuyển khoản qua QR</h1>
    <p class="transfer-reference">Nội dung chuyển khoản: <strong>TAMIE G{{ $hold->id }}</strong></p>

    <div id="transfer-expired" class="panel mb-3" @if ($expiresAt->isFuture()) hidden @endif>
        <p role="status">Đã hết thời gian giữ hàng. Nếu đã chuyển tiền, hãy gửi mã giữ hàng
            <strong>G{{ $hold->id }}</strong> và thông tin giao dịch cho cửa hàng để được đối soát.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-tamie" href="{{ route('chat.show') }}">Chat với TAMIE</a>
            <a class="btn btn-outline-dark" href="{{ route('checkout.index') }}">Quay lại đặt hàng</a>
        </div>
    </div>

    @if ($expiresAt->isFuture())
        <div id="transfer-active" class="panel transfer-grid">
            <div class="transfer-qr">
                <img src="{{ asset('images/qr.jpg') }}" alt="Mã QR minh họa" width="220">
                <p class="small text-body-secondary mt-2 mb-0">Mã QR minh họa</p>
            </div>
            <div>
                <p class="transfer-amount">Số tiền cần chuyển: <strong>{{ number_format($hold->total_amount, 0, ',', '.') }} đ</strong></p>
                <p class="alert alert-warning">Hàng được giữ đến <strong>{{ $expiresAt->copy()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y') }}</strong>.
                    Vui lòng xác nhận trước thời điểm này.</p>

                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('checkout.transfer.confirm', $hold->id) }}">
                        @csrf
                        <button class="btn btn-tamie" type="submit">Đã chuyển khoản</button>
                    </form>
                    <form method="POST" action="{{ route('checkout.transfer.cancel', $hold->id) }}"
                        onsubmit="return confirm('Chỉ hủy giữ hàng nếu bạn chưa chuyển khoản. Hủy giữ hàng?');">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-dark" type="submit">Hủy giữ hàng</button>
                    </form>
                </div>
            </div>
        </div>

        <script>
            setTimeout(() => {
                document.getElementById('transfer-active').hidden = true;
                document.getElementById('transfer-expired').hidden = false;
            }, @js(max(0, $expiresAt->getTimestamp() - now()->getTimestamp()) * 1000));
        </script>
    @endif
@endsection
