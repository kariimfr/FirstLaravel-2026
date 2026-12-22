@extends('layouts.app')

@section('content')
    <div class="container my-5">
        <div class="card w-50 mx-auto d-block">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <p class="text-secondary">{{ $checkout->order_code }}</p>
                    <p class="text-secondary">{{ Auth::user()->name }}</p>
                </div>
                <hr>

                @foreach ($checkout->checkoutBooks as $checkoutBook)
                    <div class="d-flex justify-content-between">
                        <p>{{ $checkoutBook->book->title ?? '-' }}</p>
                        <p>Rp {{ number_format($checkoutBook->price, 0, ',', '.') }}</p>
                    </div>
                @endforeach

                <hr>
                <h3 class="text-right">Total Harga : Rp {{ number_format($checkout->total_price, 0, ',', '.') }}</h3>

                {{-- Bagian Status dan Tombol Aksi sesuai Screenshot --}}
                <div class="text-center mt-4">
                    @if ($checkout->status === 'pending')
                        @if ($checkout->snap_token)
                            <button id="pay-button" class="btn btn-primary btn-block">Bayar Sekarang</button>
                        @else
                            <div class="alert alert-warning mb-0">Pembayaran belum siap. Muat ulang halaman ini.</div>
                        @endif
                    @elseif ($checkout->status === 'paid')
                        <span class="badge badge-success">belum lunas</span>
                        <br><br>
                        <a href="{{ route('checkouts.pdf', $checkout->id) }}" class="btn btn-secondary btn-block">Unduh
                            (.pdf)</a>
                    @else
                        <span class="badge badge-danger">{{ strtoupper($checkout->status) }}</span>
                    @endif
                </div>

            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}">
    </script>
    <script>
        const payButton = document.querySelector('#pay-button');
        payButton?.addEventListener('click', function(e) {
            e.preventDefault();

            snap.pay('{{ $checkout->snap_token }}', {
                onSuccess: function(result) {
                    console.log(result);
                    window.location.reload();
                },
                onPending: function(result) {
                    console.log(result);
                },
                onError: function(result) {
                    console.log(result);
                }
            });
        });
    </script>
@endpush
