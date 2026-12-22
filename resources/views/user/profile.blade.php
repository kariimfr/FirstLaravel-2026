@extends('layouts.app') {{-- Sesuaikan dengan layout utama web kamu --}}

@section('content')
    <div class="container py-4">
        <div class="row">
            <!-- Kolom Kiri: Profil Summary -->
            <div class="col-md-4 mb-4">
                <div class="card border-0 shadow-sm p-4">
                    <div class="d-flex align-items-center mb-4">
                        <!-- Form & Input tersembunyi untuk upload foto profil -->
                        <form action="{{ route('user.profile.photo') }}" method="POST" enctype="multipart/form-data"
                            id="form-photo" class="mb-0">
                            @csrf
                            <input type="file" name="photo" id="input-photo" accept="image/*" class="d-none"
                                onchange="document.getElementById('form-photo').submit();">
                        </form>

                        <!-- Label yang membungkus foto/inisial agar bisa diklik untuk ganti foto -->
                        <label for="input-photo" class="position-relative d-inline-block me-3 mb-0" style="cursor: pointer;"
                            title="Klik untuk ganti foto profil">
                            @if (Auth::user()->photo)
                                <!-- Jika user sudah upload foto -->
                                <img src="{{ asset('storage/' . Auth::user()->photo) }}" alt="Foto Profil"
                                    class="rounded-circle object-fit-cover border" style="width: 80px; height:80px;">
                                <!-- Titik Bulat Hijau (Status Online/Login) -->
                                <span class="position-absolute bottom-0 end-0 bg-success border border-white rounded-circle"
                                    style="width: 18px; height: 18px;" title="Online">
                                </span>
                            @else
                                <!-- Jika belum ada foto, tampilkan inisial huruf -->
                                <div class="avatar bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                    style="width: 80px; height: 80px; font-size: 20px;">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                                </div>
                            @endif
                        </label>

                        <div>
                            <h5 class="mb-0 fw-bold">{{ Auth::user()->name }}</h5>
                            <small class="text-muted" style="font-size: 11px;">Klik foto untuk mengganti</small>
                        </div>
                    </div>

                    <hr class="text-muted">

                    <h6 class="fw-bold text-primary mb-3">Profil Summary</h6>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Koleksi Buku</span>
                        <span class="fw-bold">{{ $bookCount }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Langganan</span>
                        <span class="fw-bold">{{ $subscriptionCount }}</span>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Daftar Transaksi & Filter -->
            <div class="col-md-8">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="fw-bold mb-0">Transaksi</h4>

                    <!-- Dropdown Filter Jenis Transaksi -->
                    <div class="dropdown">
                        <label class="form-label small text-muted mb-1">Jenis Transaksi</label>
                        <select class="form-select form-select-sm" id="filterTransaksi">
                            <option value="buku">Checkout</option>
                            <option value="langganan">Paket Langganan</option>
                        </select>
                    </div>
                </div>

                <!-- Bagian 1: List Transaksi Buku -->
                <div id="section-buku" class="transaksi-section">
                    @forelse($checkouts ?? [] as $checkout)
                        <div class="card border-0 shadow-sm mb-3 p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <small class="text-muted">
                                    {{ $checkout->created_at->format('d M Y, H:i') }} |
                                    <strong>{{ $checkout->order_code }}</strong>
                                </small>

                                {{-- Badge Status Dinamis --}}
                                @if (strtolower($checkout->status) === 'paid')
                                    <span class="badge bg-success text-white px-3 py-2 text-uppercase">PAID</span>
                                @else
                                    <span class="badge bg-warning text-dark px-3 py-2 text-uppercase">PENDING</span>
                                @endif
                            </div>

                            <hr class="my-2">

                            <ul class="list-unstyled mb-2">
                                @foreach ($checkout->checkoutBooks as $item)
                                    <li class="d-flex justify-content-between py-1">
                                        <span>- {{ $item->book->title ?? 'Buku' }}</span>
                                        <span class="fw-bold">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                <h6 class="fw-bold text-dark mb-0">
                                    Total: Rp {{ number_format($checkout->total_price, 0, ',', '.') }}
                                </h6>

                                <div class="d-flex gap-2">
                                    @if (strtolower($checkout->status) === 'paid')
                                        {{-- Jika sudah lunas (Paid): Tampilkan tombol Unduh PDF --}}
                                        <a href="{{ route('checkouts.pdf', $checkout->id) }}"
                                            class="btn btn-sm btn-secondary">Unduh (.pdf)</a>
                                    @else
                                        {{-- Jika masih Pending: Tampilkan tombol Detail Pesanan & Unduh PDF --}}
                                        <a href="{{ route('checkouts.show', $checkout->id) }}"
                                            class="btn btn-sm btn-outline-primary">Detail Pesanan</a>
                                        <a href="{{ route('checkouts.pdf', $checkout->id) }}"
                                            class="btn btn-sm btn-secondary">Unduh (.pdf)</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="card border-0 shadow-sm p-4 text-center text-muted">
                            <p class="mb-0">Belum ada riwayat transaksi pembelian buku.</p>
                        </div>
                    @endforelse
                </div>

                <!-- Bagian 2: List Transaksi Langganan (Default disembunyikan dulu) -->
                <div id="section-langganan" class="transaksi-section" style="display: none;">
                    @forelse($transactions as $trx)
                        <div class="card border-0 shadow-sm mb-3 p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <small class="text-muted">
                                    {{ $trx->created_at->format('d M Y, H:i') }}
                                </small>
                                <span class="badge bg-success-subtle text-success px-3 py-2">Transaksi Sukses</span>
                            </div>

                            <hr class="my-2">

                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <div>
                                    <h5 class="fw-bold mb-1">
                                        {{ $trx->subscriptionPackage->name_package ?? 'Paket Langganan' }}
                                    </h5>
                                    <span class="badge bg-danger text-white">
                                        Berlaku sd : {{ \Carbon\Carbon::parse($trx->expired_date)->format('d M Y') }}
                                    </span>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted d-block">Total Pembayaran</small>
                                    <h5 class="fw-bold text-dark mb-0">
                                        Rp {{ number_format($trx->subscriptionPackage->price ?? 0, 0, ',', '.') }}
                                    </h5>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="card border-0 shadow-sm p-4 text-center text-muted">
                            <p class="mb-0">Belum ada riwayat transaksi paket langganan.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('filterTransaksi').addEventListener('change', function() {
            const selectedValue = this.value;
            const sectionBuku = document.getElementById('section-buku');
            const sectionLangganan = document.getElementById('section-langganan');

            if (selectedValue === 'buku') {
                sectionBuku.style.display = 'block';
                sectionLangganan.style.display = 'none';
            } else {
                sectionBuku.style.display = 'none';
                sectionLangganan.style.display = 'block';
            }
        });
    </script>
@endpush
