<x-layout>
    <x-slot:title>Terjadi Kesalahan - KampusLMS</x-slot:title>

    <div class="error-page-wrapper">
        <section class="content-card error-page" aria-labelledby="server-error-title">
            <p class="error-page__code">500</p>

            <h1 id="server-error-title">Terjadi Kesalahan</h1>

            <p class="error-page__description">
                Permintaan Anda belum dapat diproses karena gangguan sementara.
                Silakan coba lagi beberapa saat kemudian.
            </p>

            <a href="{{ route('dashboard') }}" class="primary-btn error-page__button">
                Kembali ke Dashboard
            </a>

            <p class="error-page__help">
                Kode kesalahan: <strong>500 - Kesalahan Server</strong>
            </p>
        </section>
    </div>
</x-layout>
