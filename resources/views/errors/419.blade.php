<x-layout>
    <x-slot:title>Sesi Kedaluwarsa - KampusLMS</x-slot:title>

    <div class="error-page-wrapper">
        <section class="content-card error-page" aria-labelledby="session-expired-title">
            <p class="error-page__code">419</p>

            <h1 id="session-expired-title">Sesi Anda Telah Berakhir</h1>

            <p class="error-page__description">
                Sesi Anda sudah kedaluwarsa. Silakan buka kembali halaman yang
                digunakan, lalu coba kirim formulir sekali lagi.
            </p>

            <a href="{{ route('dashboard') }}" class="primary-btn error-page__button">
                Kembali ke Dashboard
            </a>

            <p class="error-page__help">
                Kode kesalahan: <strong>419 - Sesi Kedaluwarsa</strong>
            </p>
        </section>
    </div>
</x-layout>
