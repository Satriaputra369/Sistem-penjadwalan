<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f5fa">
    <meta name="description" content="Kelola jadwal pelatihan, penugasan petugas, pembayaran, honor, dan sertifikat dalam satu sistem.">
    <title>Sistem Penjadwalan Pelatihan &amp; Sertifikasi</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body class="landing-page">
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <header class="site-header">
        <div class="site-container header-inner">
            <a class="brand" href="#beranda" aria-label="Sistem Penjadwalan, ke beranda">
                <img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" width="42" height="42">
                <span>Sistem Penjadwalan</span>
            </a>

            <nav class="main-nav" aria-label="Navigasi utama">
                <a href="#fitur">Fitur</a>
                <a href="#cara-kerja">Cara kerja</a>
                <a href="#untuk-siapa">Untuk siapa</a>
                <a href="#faq">FAQ</a>
            </nav>

            <a class="button button-primary header-login" href="{{ config('services.skillin.login_url') }}">Masuk</a>
        </div>
    </header>

    <main id="main-content">
        <section class="hero-section" id="beranda" aria-labelledby="hero-title">
            <span class="hero-blob hero-blob-purple" aria-hidden="true"></span>
            <span class="hero-blob hero-blob-green" aria-hidden="true"></span>
            <div class="site-container hero-layout">
                <div class="hero-copy">
                    <span class="eyebrow-pill hero-enter hero-enter-badge"><span class="eyebrow-dot" aria-hidden="true"></span>Pelatihan &amp; sertifikasi</span>
                    <h1 class="hero-enter hero-enter-title" id="hero-title" aria-label="Jadwal pelatihan, petugas, dan pembayaran dalam satu tempat">Jadwal pelatihan, petugas, dan pembayaran dalam <span class="hero-title-mark">satu tempat</span></h1>
                    <p class="hero-description hero-enter hero-enter-description">Kelola program pelatihan dan uji kompetensi: jadwalkan, tugaskan instruktur atau asesor, catat pembayaran dan honor, lalu pantau sertifikatnya.</p>

                    <div class="hero-actions hero-enter hero-enter-actions">
                        <a class="button button-primary button-large" href="{{ config('services.skillin.login_url') }}">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h5a4 4 0 0 1 4 4v8a4 4 0 0 1-4 4h-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Masuk melalui Skillin
                        </a>
                        <a class="button button-secondary button-large" href="#fitur">Lihat fitur<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14m-6-6 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                    </div>

                    <p class="access-note hero-enter hero-enter-note">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 10V7a4 4 0 1 1 8 0v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                        Akses hanya untuk pengguna terdaftar.
                    </p>
                </div>

                <div class="preview-stage">
                <div class="calendar-preview" role="img" aria-label="Contoh kalender program yang menampilkan jadwal pelatihan, Sertifikasi, dan sertifikat">
                    <div class="calendar-topline">
                        <h2>Program &amp; Jadwal</h2>
                        <div class="calendar-tabs" aria-hidden="true"><span class="is-active">Kalender</span><span>Status</span><span>Board</span></div>
                    </div>
                    <div class="calendar-legend" aria-hidden="true">
                        <span class="legend-item legend-training">Pelatihan</span>
                        <span class="legend-item legend-ujk">Sertifikasi</span>
                        <span class="legend-item legend-certificate">Sertifikat</span>
                    </div>
                    <div class="calendar-weekdays" aria-hidden="true">
                        <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                    </div>
                    <div class="calendar-date-grid" aria-hidden="true">
                        <span>7</span><span>8</span><span>9</span><span class="today"><span>10</span></span><span>11</span><span>12</span><span>13</span>
                    </div>
                    <div class="calendar-events" aria-hidden="true">
                        <span class="calendar-event event-ujk"><span class="event-full">Sertifikasi Kompetensi Digital · Mitra A</span><span class="event-short">Sertifikasi Digital</span></span>
                        <span class="calendar-event event-training"><span class="event-full">Pelatihan Layanan Prima · Mitra B</span><span class="event-short">Pelatihan Prima</span></span>
                        <span class="calendar-event event-ai"><span class="event-full">Pelatihan AI · Mitra C</span><span class="event-short">Pelatihan AI</span></span>
                    </div>
                    <div class="calendar-date-grid calendar-date-grid-second" aria-hidden="true">
                        <span>14</span><span>15</span><span>16</span><span>17</span><span>18</span><span>19</span><span>20</span>
                    </div>
                    <div class="calendar-events calendar-events-second" aria-hidden="true">
                        <span class="calendar-event event-certificate">Sertifikat</span>
                        <span class="calendar-event event-training">Pelatihan Web · Mitra A</span>
                        <span class="calendar-event event-ujk">Sertifikasi Keselamatan · Mitra D</span>
                    </div>
                </div>
                <div class="hero-toast hero-toast-certificate" aria-hidden="true"><span class="toast-icon toast-icon-green"><svg viewBox="0 0 24 24" fill="none"><path d="m5 12 5 5L20 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>Sertifikat keluar - 14 Des</div>
                <div class="hero-toast hero-toast-honor" aria-hidden="true"><span class="toast-icon toast-icon-amber"><svg viewBox="0 0 24 24" fill="none"><path d="M3 7a2 2 0 0 1 2-2h14v4M3 7v11a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-8a1 1 0 0 0-1-1H5a2 2 0 0 1-2-2Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M16 14h.01" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg></span>Honor terbayar</div>
                </div>
            </div>
        </section>

        <section class="content-section features-section" id="fitur" aria-labelledby="features-title">
            <div class="site-container">
                <div class="section-heading scroll-reveal">
                    <span class="section-kicker">Fitur</span>
                    <h2 id="features-title">Semua yang dibutuhkan admin dan petugas</h2>
                    <p>Dibuat mengikuti cara kerja lembaga pelatihan dan sertifikasi.</p>
                </div>

                <div class="feature-grid">
                    <div class="reveal-wrap scroll-reveal"><article class="feature-card">
                        <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="5" width="17" height="16" rx="2.5" stroke="currentColor" stroke-width="1.8"/><path d="M8 3v4M16 3v4M4 9.5h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
                        <h3>Kalender program</h3>
                        <p>Lihat semua pelatihan dan uji kompetensi dalam tampilan Kalender, Status, atau Board.</p>
                    </article></div>
                    <div class="reveal-wrap scroll-reveal"><article class="feature-card">
                        <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M16 20v-1.7a3.3 3.3 0 0 0-3.3-3.3H7.3A3.3 3.3 0 0 0 4 18.3V20m15 0v-1.7a3.3 3.3 0 0 0-2.5-3.2M10 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm7-6.7a3.5 3.5 0 0 1 0 6.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <h3>Penugasan petugas</h3>
                        <p>Pilih instruktur atau asesor untuk setiap program. Petugas melihat tugasnya sendiri.</p>
                    </article></div>
                    <div class="reveal-wrap scroll-reveal"><article class="feature-card">
                        <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="10" r="2.3" stroke="currentColor" stroke-width="1.8"/></svg></span>
                        <h3>Lokasi di peta</h3>
                        <p>Tandai titik lokasi kegiatan supaya petugas sampai di tempat yang benar.</p>
                    </article></div>
                    <div class="reveal-wrap scroll-reveal"><article class="feature-card">
                        <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3" y="5" width="18" height="14" rx="2.5" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 9h17M7 15h3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
                        <h3>Pembayaran mitra</h3>
                        <p>Catat skema, termin, dan status pembayaran dari setiap mitra.</p>
                    </article></div>
                    <div class="reveal-wrap scroll-reveal"><article class="feature-card">
                        <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3" y="6" width="18" height="14" rx="2.5" stroke="currentColor" stroke-width="1.8"/><path d="M16 13h5M3.5 9.5h17" stroke="currentColor" stroke-width="1.8"/><circle cx="16" cy="15.5" r="1" fill="currentColor"/></svg></span>
                        <h3>Honor petugas</h3>
                        <p>Pantau honor per petugas: belum dibayar atau sudah terbayar.</p>
                    </article></div>
                    <div class="reveal-wrap scroll-reveal"><article class="feature-card">
                        <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="5" stroke="currentColor" stroke-width="1.8"/><path d="m8.5 12-1 9 4.5-2.5 4.5 2.5-1-9" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></span>
                        <h3>Sertifikat dan laporan</h3>
                        <p>Pantau perkiraan sertifikat keluar dan ringkasan pendapatan.</p>
                    </article></div>
                </div>
            </div>
        </section>

        <section class="content-section workflow-section" id="cara-kerja" aria-labelledby="workflow-title">
            <div class="site-container">
                <div class="section-heading scroll-reveal">
                    <span class="section-kicker">Cara kerja</span>
                    <h2 id="workflow-title">Tiga langkah, satu alur</h2>
                </div>
                <div class="workflow-grid">
                    <article class="workflow-step scroll-reveal"><span class="step-number">1</span><div><h3>Admin menjadwalkan</h3><p>Isi mitra, tanggal, lokasi, petugas, dan biaya program.</p></div></article>
                    <article class="workflow-step scroll-reveal"><span class="step-number">2</span><div><h3>Petugas melihat tugas</h3><p>Jadwal, lokasi, dan rekan tugas tampil di HP petugas.</p></div></article>
                    <article class="workflow-step scroll-reveal"><span class="step-number">3</span><div><h3>Pembayaran dan sertifikat dicatat</h3><p>Termin, honor, dan perkiraan sertifikat tersimpan di satu tempat.</p></div></article>
                </div>
            </div>
        </section>

        <section class="content-section audience-section" id="untuk-siapa" aria-labelledby="audience-title">
            <div class="site-container">
                <div class="section-heading scroll-reveal">
                    <span class="section-kicker">Untuk siapa</span>
                    <h2 id="audience-title">Dua peran, tampilan yang sesuai</h2>
                </div>
                <div class="audience-grid">
                    <div class="reveal-wrap scroll-reveal"><article class="audience-card">
                        <div class="audience-title"><span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3" y="4" width="18" height="13" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 21h8m-4-4v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><h3>Untuk admin</h3></div>
                        <ul class="check-list"><li>Menjadwalkan program dan menugaskan petugas</li><li>Mencatat pembayaran mitra dan honor petugas</li><li>Memantau kalender, status, dan pendapatan</li><li>Mengelola data mitra dan petugas</li></ul>
                        <svg class="audience-illustration" viewBox="0 0 170 130" aria-hidden="true"><rect x="2" y="2" width="166" height="112" rx="10" fill="#fff" stroke="#C9CDD8" stroke-width="2"/><rect x="2" y="2" width="38" height="112" rx="10" fill="#ECEBFD"/><rect x="50" y="14" width="60" height="8" rx="4" fill="#C9CDD8"/><rect x="50" y="34" width="70" height="12" rx="6" fill="#DCEBFE"/><rect x="62" y="52" width="80" height="12" rx="6" fill="#E4DDFB"/><rect x="50" y="70" width="46" height="12" rx="6" fill="#DCEBFE"/><rect x="100" y="70" width="40" height="12" rx="6" fill="#D6F2E0"/><rect x="50" y="90" width="90" height="12" rx="6" fill="#E4DDFB"/></svg>
                    </article></div>
                    <div class="reveal-wrap scroll-reveal"><article class="audience-card">
                        <div class="audience-title"><span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="7" y="2.5" width="10" height="19" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M10 18.5h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><h3>Untuk petugas</h3></div>
                        <ul class="check-list"><li>Melihat jadwal tugas sendiri di HP</li><li>Membuka lokasi kegiatan di Google Maps</li><li>Memantau status honor sendiri</li><li>Melihat rekan tugas di tiap program</li></ul>
                        <svg class="audience-illustration audience-illustration-phone" viewBox="0 0 120 190" aria-hidden="true"><rect x="2" y="2" width="116" height="200" rx="18" fill="#fff" stroke="#C9CDD8" stroke-width="2"/><rect x="14" y="20" width="92" height="12" rx="6" fill="#ECEBFD"/><rect x="14" y="42" width="92" height="38" rx="8" fill="#F5F6FA"/><rect x="22" y="50" width="30" height="8" rx="4" fill="#E4DDFB"/><rect x="22" y="64" width="64" height="6" rx="3" fill="#C9CDD8"/><rect x="14" y="88" width="92" height="38" rx="8" fill="#F5F6FA"/><rect x="22" y="96" width="30" height="8" rx="4" fill="#DCEBFE"/><rect x="22" y="110" width="52" height="6" rx="3" fill="#C9CDD8"/><rect x="14" y="134" width="92" height="38" rx="8" fill="#F5F6FA"/><rect x="22" y="142" width="30" height="8" rx="4" fill="#D6F2E0"/><rect x="22" y="156" width="40" height="6" rx="3" fill="#C9CDD8"/></svg>
                    </article></div>
                </div>
            </div>
        </section>

        <section class="content-section faq-section" id="faq" aria-labelledby="faq-title">
            <div class="site-container">
                <div class="section-heading scroll-reveal">
                    <span class="section-kicker">FAQ</span>
                    <h2 id="faq-title">Pertanyaan umum</h2>
                </div>
                <div class="faq-list">
                    <details class="faq-item scroll-reveal" open>
                        <summary>Bagaimana cara mendapatkan akun?<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></summary>
                        <div class="faq-answer">Akun dibuat dan dikelola melalui Skill.in. Hubungi admin lembaga Anda untuk meminta akses, lalu masuk melalui tombol Masuk.</div>
                    </details>
                    <details class="faq-item scroll-reveal">
                        <summary>Apa saja yang bisa dilihat petugas?<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></summary>
                        <div class="faq-answer">Petugas dapat melihat program yang ditugaskan kepadanya, lokasi, rekan tugas, dan status honor sendiri. Pembayaran mitra dan honor petugas lain tidak ditampilkan.</div>
                    </details>
                    <details class="faq-item scroll-reveal">
                        <summary>Apakah bisa dibuka lewat HP?<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></summary>
                        <div class="faq-answer">Bisa. Tampilan petugas cocok digunakan lewat HP, sedangkan admin lebih nyaman menggunakan layar komputer.</div>
                    </details>
                </div>
            </div>
        </section>

        <section class="cta-section" aria-labelledby="cta-title">
            <div class="site-container cta-inner">
                <span class="cta-ring cta-ring-one" aria-hidden="true"></span><span class="cta-ring cta-ring-two" aria-hidden="true"></span>
                <h2 id="cta-title" class="scroll-reveal">Sudah punya akun? Masuk untuk melihat jadwal.</h2>
                <p>Masuk menggunakan akun Skillin kamu.</p>
                <a class="button button-light button-large" href="{{ config('services.skillin.login_url') }}">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h5a4 4 0 0 1 4 4v8a4 4 0 0 1-4 4h-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Masuk melalui Skillin
                </a>
                <p class="cta-footnote">Belum punya akses? Hubungi admin lembaga.</p>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="site-container footer-inner">
            <a class="brand footer-brand" href="#beranda" aria-label="Sistem Penjadwalan, kembali ke atas">
                <img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" width="38" height="38">
                <span>Sistem Penjadwalan</span>
            </a>
            <nav class="footer-nav" aria-label="Navigasi footer"><a href="#fitur">Fitur</a><a href="#cara-kerja">Cara kerja</a><a href="#faq">FAQ</a><a href="{{ config('services.skillin.login_url') }}">Masuk</a></nav>
            <p>© {{ now()->year }} Sistem Penjadwalan Pelatihan &amp; Sertifikasi</p>
        </div>
    </footer>
</body>
</html>
