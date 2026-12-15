@extends('layouts.app')

@section('title', 'Form Pesanan')

@section('content')
<section class="container py-5">
    <div class="mb-4">
        <p class="text-brand fw-semibold mb-1">Pengiriman</p>
        <h1 class="section-title h2 mb-0">Form Pesanan Souvenir</h1>
    </div>

    @if (empty($provinsi))
        <div class="alert alert-warning" role="alert">
            <i class="bi bi-wifi-off me-2"></i>Daftar provinsi belum tersedia saat ini. Pastikan koneksi internet aktif atau konfigurasi SSL PHP sudah benar.
        </div>
    @endif

    <div class="card card-soft" style="max-width:42rem">
        <div class="card-body p-4">
            <form>
                <div class="mb-3">
                    <label for="nama" class="form-label fw-semibold">Nama penerima</label>
                    <input type="text" id="nama" name="nama" class="form-control" placeholder="Masukkan nama penerima">
                </div>

                <div class="mb-3">
                    <label for="provinsi" class="form-label fw-semibold">Provinsi</label>
                    <select id="provinsi" name="provinsi" class="form-select">
                        <option value="">Pilih provinsi</option>
                        @foreach ($provinsi as $p)
                            <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-0">
                    <label for="kota" class="form-label fw-semibold">Kota / Kabupaten</label>
                    <select id="kota" name="kota" class="form-select">
                        <option value="">Pilih kota</option>
                    </select>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.getElementById('provinsi').addEventListener('change', async function () {
    const kota = document.getElementById('kota');

    if (!this.value) {
        kota.innerHTML = '<option value="">Pilih kota</option>';
        return;
    }

    kota.innerHTML = '<option value="">Memuat...</option>';

    try {
        const res = await fetch('/pesan/kota/' + encodeURIComponent(this.value));
        const data = res.ok ? await res.json() : [];

        kota.innerHTML = '<option value="">Pilih kota</option>';
        data.forEach(function (k) {
            const option = document.createElement('option');
            option.value = k.id;
            option.textContent = k.name;
            kota.appendChild(option);
        });
    } catch (e) {
        kota.innerHTML = '<option value="">Gagal memuat kota</option>';
    }
});
</script>
@endpush
