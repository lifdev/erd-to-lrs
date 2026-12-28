@extends('layouts.app')

@section('title', 'Dari ERD ke LRS dalam satu skema')
@section('description', 'Tulis struktur tabel dan relasi sekali, atau impor file CSV dan SQLite .db untuk menghasilkan diagram ERD, transformasi, dan LRS di browser.')
@section('body_class', 'page-home')

@section('content')
<main id="main-content" class="home-main">
    <section class="home-hero">
        <div class="home-container hero-grid">
            <div class="hero-copy">
                <h1>Satu teks skema untuk ERD, transformasi, dan LRS.</h1>
                <p>Tulis tabel dan relasi sekali, atau impor file CSV dan SQLite (.db). Ketiga diagram diperbarui dari data yang sama dan tersimpan langsung di browser kamu.</p>
                <div class="hero-actions">
                    <a class="btn primary" href="/lrs">Buka editor LRS</a>
                    <a class="btn" href="/erd">Mulai dari ERD</a>
                </div>
            </div>

            <div class="preview-frame" aria-label="Contoh skema kategori dan produk beserta bentuk diagramnya">
                <div class="preview-head">
                    <span>Contoh skema</span>
                    <code>kategori &rarr; produk (1:0M)</code>
                </div>
                <pre class="preview-code"><code><span class="kw">table</span> kategori
  id <span class="meta">Bigint pk</span>
  nama <span class="meta">Varchar</span>

<span class="kw">table</span> produk
  id <span class="meta">Bigint pk</span>
  kategori_id <span class="meta">Bigint fk</span>
  nama <span class="meta">Varchar</span>

<span class="kw">rel</span> kategori.id 1:0M produk.kategori_id memiliki</code></pre>
                <div class="preview-diagram">
                    <svg viewBox="0 0 460 112" width="460" height="112" role="img" aria-label="Pratinjau relasi satu ke banyak antara tabel kategori dan produk">
                        <rect x="10" y="16" width="132" height="80" rx="4" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5" />
                        <line x1="10" y1="44" x2="142" y2="44" stroke="var(--ink)" stroke-width="1.5" />
                        <text x="76" y="34" text-anchor="middle" fill="var(--ink)" font-family="IBM Plex Sans, sans-serif" font-size="13" font-weight="600">kategori</text>
                        <text x="20" y="64" fill="var(--accent)" font-family="IBM Plex Mono, monospace" font-size="11" font-weight="500">PK</text>
                        <text x="42" y="64" fill="var(--ink)" font-family="IBM Plex Mono, monospace" font-size="11">id</text>
                        <text x="42" y="83" fill="var(--ink-muted)" font-family="IBM Plex Mono, monospace" font-size="11">nama</text>

                        <line x1="142" y1="56" x2="294" y2="56" stroke="var(--ink)" stroke-width="1.5" />
                        <line x1="152" y1="46" x2="152" y2="66" stroke="var(--ink)" stroke-width="1.5" />
                        <line x1="159" y1="46" x2="159" y2="66" stroke="var(--ink)" stroke-width="1.5" />
                        <circle cx="268" cy="56" r="5" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5" />
                        <path d="M294 46 L276 56 L294 66" fill="none" stroke="var(--ink)" stroke-width="1.5" />
                        <text x="218" y="45" text-anchor="middle" fill="var(--ink-muted)" font-family="IBM Plex Sans, sans-serif" font-size="11">memiliki</text>

                        <rect x="294" y="10" width="156" height="92" rx="4" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5" />
                        <line x1="294" y1="38" x2="450" y2="38" stroke="var(--ink)" stroke-width="1.5" />
                        <text x="372" y="28" text-anchor="middle" fill="var(--ink)" font-family="IBM Plex Sans, sans-serif" font-size="13" font-weight="600">produk</text>
                        <text x="304" y="57" fill="var(--accent)" font-family="IBM Plex Mono, monospace" font-size="11" font-weight="500">PK</text>
                        <text x="326" y="57" fill="var(--ink)" font-family="IBM Plex Mono, monospace" font-size="11">id</text>
                        <text x="304" y="75" fill="var(--accent)" font-family="IBM Plex Mono, monospace" font-size="11" font-weight="500">FK</text>
                        <text x="326" y="75" fill="var(--ink)" font-family="IBM Plex Mono, monospace" font-size="11">kategori_id</text>
                        <text x="326" y="93" fill="var(--ink-muted)" font-family="IBM Plex Mono, monospace" font-size="11">nama</text>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    <section class="home-section">
        <div class="home-container">
            <div class="section-head">
                <h2>Tiga tampilan dari satu sumber data</h2>
                <p>Setiap halaman membaca dan menyimpan skema yang sama di browser, jadi kamu bisa berpindah tahap tanpa mengetik ulang tabel atau relasi.</p>
            </div>
            <div class="stages-list">
                <a class="stage-card" href="/erd">
                    <div class="stage-top">
                        <span class="stage-num">01</span>
                        <span class="stage-route">/erd</span>
                    </div>
                    <svg class="stage-thumb" viewBox="0 0 240 72" width="240" height="72" aria-hidden="true">
                        <rect x="8" y="20" width="60" height="32" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5" />
                        <line x1="68" y1="36" x2="92" y2="36" stroke="var(--ink)" stroke-width="1.5" />
                        <path d="M120 14 L148 36 L120 58 L92 36 Z" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5" />
                        <line x1="148" y1="36" x2="172" y2="36" stroke="var(--ink)" stroke-width="1.5" />
                        <rect x="172" y="20" width="60" height="32" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5" />
                        <text x="80" y="29" text-anchor="middle" fill="var(--ink)" font-family="IBM Plex Sans, sans-serif" font-size="11" font-weight="600">1</text>
                        <text x="160" y="29" text-anchor="middle" fill="var(--ink)" font-family="IBM Plex Sans, sans-serif" font-size="11" font-weight="600">M</text>
                    </svg>
                    <h3>Diagram ERD</h3>
                    <p>Menampilkan entitas, daftar atribut, belah ketupat nama relasi, dan kardinalitas 1 atau M. Setiap elemen bisa digeser dan dirapikan otomatis.</p>
                    <span class="stage-cta">Buka ERD</span>
                </a>

                <a class="stage-card" href="/transformasi">
                    <div class="stage-top">
                        <span class="stage-num">02</span>
                        <span class="stage-route">/transformasi</span>
                    </div>
                    <svg class="stage-thumb" viewBox="0 0 240 72" width="240" height="72" aria-hidden="true">
                        <rect x="8" y="20" width="60" height="32" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5" />
                        <rect x="84" y="8" width="148" height="56" rx="2" fill="none" stroke="var(--box-stroke)" stroke-width="1.6" stroke-dasharray="6 4" />
                        <line x1="68" y1="36" x2="92" y2="36" stroke="var(--ink)" stroke-width="1.5" />
                        <path d="M120 14 L148 36 L120 58 L92 36 Z" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5" />
                        <line x1="148" y1="36" x2="164" y2="36" stroke="var(--ink)" stroke-width="1.5" />
                        <rect x="164" y="20" width="60" height="32" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5" />
                    </svg>
                    <h3>Transformasi ERD ke LRS</h3>
                    <p>Kotak putus-putus abu-abu menandai entitas dan relasi yang melebur menjadi satu tabel LRS berdasarkan aturan 1:M, 1:1, dan M:M.</p>
                    <span class="stage-cta">Buka Transformasi</span>
                </a>

                <a class="stage-card" href="/lrs">
                    <div class="stage-top">
                        <span class="stage-num">03</span>
                        <span class="stage-route">/lrs</span>
                    </div>
                    <svg class="stage-thumb" viewBox="0 0 240 72" width="240" height="72" aria-hidden="true">
                        <rect x="12" y="14" width="76" height="44" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5" />
                        <line x1="12" y1="29" x2="88" y2="29" stroke="var(--ink)" stroke-width="1.5" />
                        <line x1="34" y1="29" x2="34" y2="58" stroke="var(--ink)" stroke-width="1.2" />
                        <text x="23" y="45" text-anchor="middle" fill="var(--ink)" font-family="IBM Plex Mono, monospace" font-size="9" font-weight="500">PK</text>
                        <line x1="88" y1="42" x2="152" y2="42" stroke="var(--ink)" stroke-width="1.5" />
                        <path d="M152 35 L140 42 L152 49" fill="none" stroke="var(--ink)" stroke-width="1.5" />
                        <rect x="152" y="14" width="76" height="44" fill="var(--surface)" stroke="var(--ink)" stroke-width="1.5" />
                        <line x1="152" y1="29" x2="228" y2="29" stroke="var(--ink)" stroke-width="1.5" />
                        <line x1="174" y1="29" x2="174" y2="58" stroke="var(--ink)" stroke-width="1.2" />
                        <text x="163" y="45" text-anchor="middle" fill="var(--ink)" font-family="IBM Plex Mono, monospace" font-size="9" font-weight="500">FK</text>
                    </svg>
                    <h3>Diagram LRS</h3>
                    <p>Tabel akhir lengkap dengan penanda PK/FK, notasi garis crow's foot, pembuat relasi lewat dropdown, serta impor dan ekspor CSV, .db, dan PNG.</p>
                    <span class="stage-cta">Buka LRS</span>
                </a>
            </div>
        </div>
    </section>

    <section class="home-section">
        <div class="home-container spec-grid">
            <div>
                <div class="section-head">
                    <h2>Aturan sintaks ringkas</h2>
                    <p>Tulis langsung di panel Skema tanpa perlu konfigurasi tambahan.</p>
                </div>
                <table class="spec-table">
                    <thead>
                        <tr>
                            <th scope="col">Bagian</th>
                            <th scope="col">Format penulisan</th>
                            <th scope="col">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Tabel</td>
                            <td><code>table nama_tabel</code></td>
                            <td>Membuka definisi entitas atau tabel baru.</td>
                        </tr>
                        <tr>
                            <td>Kolom</td>
                            <td><code>id Bigint pk</code></td>
                            <td>Nama kolom, tipe data, dan opsional <code>pk</code> atau <code>fk</code>.</td>
                        </tr>
                        <tr>
                            <td>Relasi</td>
                            <td><code>rel a.id 1:0M b.a_id memiliki</code></td>
                            <td>Menghubungkan dua kolom; nama relasi dipakai di ERD dan Transformasi.</td>
                        </tr>
                        <tr>
                            <td>Kardinalitas</td>
                            <td><code>1</code>, <code>01</code>, <code>M</code>, <code>1M</code>, <code>0M</code></td>
                            <td>Ditulis di kedua sisi titik dua pada baris <code>rel</code>.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <aside class="spec-aside">
                <h3>Format dan penyimpanan</h3>
                <ul class="spec-list">
                    <li><strong>Impor skema (LRS):</strong> membaca CSV hasil ekspor aplikasi, CSV <code>information_schema</code> MySQL, dan file SQLite (<code>.db</code>, <code>.sqlite</code>, <code>.sqlite3</code>).</li>
                    <li><strong>Ekspor file:</strong> PNG berlatar putih di semua diagram, ditambah CSV dan SQLite <code>.db</code> dari halaman LRS.</li>
                    <li><strong>Tersimpan di browser:</strong> skema dan posisi tabel disimpan di <code>localStorage</code> perangkat kamu tanpa akun atau pengiriman ke server.</li>
                </ul>
            </aside>
        </div>
    </section>
</main>

<footer class="site-footer">
    <div class="home-container footer-inner">
        <div class="footer-brand"><span>ERD2LRS</span><span class="footer-credit">by Lifdev</span></div>
        <nav class="footer-links" aria-label="Tautan halaman">
            <a href="/erd">ERD</a>
            <a href="/transformasi">Transformasi</a>
            <a href="/lrs">LRS</a>
        </nav>
    </div>
</footer>
@endsection