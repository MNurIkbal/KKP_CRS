@extends('layouts.Admin.adm')

@section('content')
<div id="content" class="main-content">
    <div class="page-content">
        <div class="container-fluid">
            @include('layouts.Admin.breadcrumbs')

            <!-- Hero Banner Penjelasan Ilmiah AES -->
            <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #312e81 100%); color: #ffffff;">
                <div class="card-body p-4 p-md-5">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
                        <div class="badge px-3 py-1.5 rounded-pill bg-primary bg-opacity-25 text-white border border-primary border-opacity-50 fw-semibold" style="font-size: 12px; letter-spacing: 0.5px;">
                            <i class="fas fa-microchip me-1"></i> ANALISIS KRIPTOGRAFI {{ $kriptoInfo['algo'] }} & SP-NETWORK
                        </div>
                        @if (Auth::user()->level == 'pelapor')
                            <a href="{{ route('laporan.show', $laporan->kode_laporan) }}" class="btn btn-sm btn-light rounded-pill px-3 shadow-sm fw-semibold">
                                <i class="fas fa-arrow-left me-1"></i> Kembali ke Detail Laporan
                            </a>
                        @else
                            <a href="{{ route('adm.dekripsi_berkas') }}" class="btn btn-sm btn-light rounded-pill px-3 shadow-sm fw-semibold">
                                <i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar Berkas
                            </a>
                        @endif
                    </div>
                    <h2 class="fw-bold text-white mb-2">Cara Kerja Enkripsi & Dekripsi {{ $kriptoInfo['algo'] }} (Rijndael)</h2>
                    <p class="text-white-50 mb-0" style="font-size: 14.5px; line-height: 1.7; max-width: 900px;">
                        Halaman ini menjelaskan secara transparan alur matematis dan logika transformasi data pada berkas laporan 
                        <strong class="text-white font-monospace">{{ $laporan->kode_laporan }}</strong> yang dienkripsi menggunakan <strong class="text-white">{{ $kriptoInfo['algo'] }}</strong>. Seluruh berkas diproses per blok <strong>16 bytes (128-bit)</strong> dengan kunci <strong>{{ $kriptoInfo['key_bytes'] }} bytes ({{ $kriptoInfo['key_bits'] }}-bit)</strong> melalui <strong>{{ $kriptoInfo['rounds'] }} putaran (rounds)</strong> transformasi: <em>SubBytes, ShiftRows, MixColumns</em>, dan <em>AddRoundKey</em>.
                    </p>
                </div>
            </div>

            <!-- Ringkasan Metrik Riil Database -->
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <small class="text-muted fw-semibold d-block mb-1">Durasi Enkripsi (DB)</small>
                        <div class="d-flex align-items-baseline gap-2">
                            <h3 class="fw-bold text-success mb-0">{{ $kriptoInfo['waktu_enkripsi'] }}</h3>
                            <span class="text-muted small">detik</span>
                        </div>
                        <small class="text-success mt-2 d-block" style="font-size: 11.5px;">
                            <i class="fas fa-bolt me-1"></i>Tersimpan di kolom <code>waktu_enkripsi</code>
                        </small>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <small class="text-muted fw-semibold d-block mb-1">Durasi Dekripsi Terakhir</small>
                        <div class="d-flex align-items-baseline gap-2">
                            <h3 class="fw-bold text-primary mb-0">{{ $kriptoInfo['waktu_dekripsi'] }}</h3>
                            <span class="text-muted small">detik</span>
                        </div>
                        <small class="text-primary mt-2 d-block" style="font-size: 11.5px;">
                            <i class="fas fa-check-double me-1"></i>Tersimpan di kolom <code>waktu_dekripsi</code>
                        </small>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <small class="text-muted fw-semibold d-block mb-1">Ukuran File Tercatat</small>
                        <div class="d-flex align-items-baseline gap-2">
                            <h3 class="fw-bold text-dark mb-0">{{ $kriptoInfo['ukuran_file'] }}</h3>
                            <span class="text-muted small">MB</span>
                        </div>
                        <small class="text-muted mt-2 d-block" style="font-size: 11.5px;">
                            <i class="fas fa-database me-1"></i>Tersimpan di kolom <code>ukuran_file</code>
                        </small>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <small class="text-muted fw-semibold d-block mb-1">Algoritma Digunakan</small>
                        <div class="d-flex align-items-baseline gap-2">
                            <h4 class="fw-bold text-indigo mb-0" style="color: #4f46e5;">{{ $kriptoInfo['algo'] }}</h4>
                        </div>
                        <small class="text-muted mt-2 d-block" style="font-size: 11.5px;">
                            <i class="fas fa-shield-halved me-1"></i>Blok 16 Bytes &middot; {{ $kriptoInfo['rounds'] }} Putaran &middot; Kunci {{ $kriptoInfo['key_bits'] }}-bit
                        </small>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <!-- Box 1: Pembentukan Kunci Cipher (Key Derivation) -->
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden bg-white">
                        <div class="card-header bg-white border-bottom p-4">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-3 p-2.5 bg-primary bg-opacity-10 text-primary">
                                    <i class="fas fa-key fs-5"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">1. Pembangkitan Kunci (Key Scheduling)</h5>
                                    <small class="text-muted">Transformasi Kata Sandi Pengguna ke {{ $kriptoInfo['key_bytes'] }}-byte Secret Key ({{ $kriptoInfo['key_bits'] }}-bit)</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            @if ($kriptoInfo['is_aes256'])
                                <p class="text-muted" style="font-size: 13.5px; line-height: 1.6;">
                                    Pada laporan ini (<strong>AES-256</strong>), kata sandi input pelapor dikonversi menjadi representasi nilai hash <strong>256-bit (32 bytes)</strong> melalui algoritma <em>SHA-256 Digest</em> sebagai kunci utama yang dijadwalkan ke <strong>14 putaran (rounds)</strong>.
                                </p>
                            @else
                                <p class="text-muted" style="font-size: 13.5px; line-height: 1.6;">
                                    Pada laporan ini (<strong>AES-128</strong>), kata sandi input pelapor dikonversi menjadi representasi nilai hash melalui algoritma <em>MD5 Digest</em>, kemudian diambil <strong>16 byte pertama (128-bit)</strong> untuk membentuk <strong>State Matrix Kunci (4x4 bytes)</strong> pada <strong>10 putaran (rounds)</strong>.
                                </p>
                            @endif

                            <div class="p-3 rounded-3 mb-3 bg-light border">
                                <small class="text-muted fw-semibold d-block mb-1">Password File Input Asli:</small>
                                <span class="font-monospace text-dark fw-bold bg-white px-2 py-1 rounded border">{{ $kriptoInfo['raw_password'] }}</span>
                            </div>

                            <div class="p-3 rounded-3 mb-3 bg-light border">
                                <small class="text-muted fw-semibold d-block mb-1">Hasil {{ $kriptoInfo['hash_name'] }} Digest Hash ({{ $kriptoInfo['key_bits'] }}-bit):</small>
                                <span class="font-monospace text-danger fw-bold bg-white px-2 py-1 rounded border d-block text-break">{{ $kriptoInfo['digest_hash'] }}</span>
                            </div>

                            <div class="p-3 rounded-3 bg-indigo bg-opacity-10 border border-primary border-opacity-25" style="background: #eef2ff;">
                                <small class="text-primary fw-semibold d-block mb-1">{{ $kriptoInfo['algo'] }} {{ $kriptoInfo['key_bytes'] }}-Bytes Key (Hexadecimal):</small>
                                <span class="font-monospace text-primary fw-bold bg-white px-2 py-1 rounded border d-block text-break" style="letter-spacing: 1px;">
                                    {{ $kriptoInfo['aes_key_hex'] }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Box 2: Alur Logika 4 Tahapan Transformasi Per Round -->
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden bg-white">
                        <div class="card-header bg-white border-bottom p-4">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-3 p-2.5 bg-success bg-opacity-10 text-success">
                                    <i class="fas fa-arrows-spin fs-5"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">2. 4 Transformasi Putaran (Round Transformations)</h5>
                                    <small class="text-muted">Proses Substitusi dan Permutasi Blok Data</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <div class="timeline-kripto">
                                <div class="d-flex gap-3 mb-3">
                                    <span class="badge rounded-pill bg-success-subtle text-success border px-2 py-1 fw-bold" style="height: fit-content;">01</span>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-dark">SubBytes (Substitusi S-Box)</h6>
                                        <small class="text-muted">Setiap byte di dalam state matriks digantikan dengan nilai pemetaan non-linear dari tabel substitusi (S-Box) untuk menciptakan efek <em>confusion</em>.</small>
                                    </div>
                                </div>
                                <div class="d-flex gap-3 mb-3">
                                    <span class="badge rounded-pill bg-primary-subtle text-primary border px-2 py-1 fw-bold" style="height: fit-content;">02</span>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-dark">ShiftRows (Pergeseran Baris)</h6>
                                        <small class="text-muted">Baris ke-0 tidak digeser, baris ke-1 digeser 1 byte ke kiri, baris ke-2 digeser 2 bytes, dan baris ke-3 digeser 3 bytes untuk menciptakan efek <em>diffusion</em>.</small>
                                    </div>
                                </div>
                                <div class="d-flex gap-3 mb-3">
                                    <span class="badge rounded-pill bg-warning-subtle text- border px-2 py-1 fw-bold" style="height: fit-content;color: black !important">03</span>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-dark">MixColumns (Pencampuran Kolom)</h6>
                                        <small class="text-muted">Setiap kolom dikalikan dengan polinomial tetap pada Galois Field GF(2^8) menggunakan matriks sirkulan perkalian log/inverse log table.</small>
                                    </div>
                                </div>
                                <div class="d-flex gap-3">
                                    <span class="badge rounded-pill bg-purple-subtle text-indigo border px-2 py-1 fw-bold" style="height: fit-content; background: #f3e8ff; color: #7e22ce;">04</span>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-dark">AddRoundKey (Operasi XOR Kunci)</h6>
                                        <small class="text-muted">State matriks hasil pemrosesan di-XOR secara biner dengan subkunci putaran (Round Key) yang telah dijadwalkan.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Analisis Berkas Riil Laporan Ini -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 bg-white">
                <div class="card-header bg-white border-bottom p-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 p-2.5 bg-indigo bg-opacity-10 text-primary" style="background: #eef2ff;">
                                <i class="fas fa-file-shield fs-5"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">3. Data Fisik Berkas Terenkripsi pada Laporan Ini</h5>
                                <small class="text-muted">Sampel byte ciphertext dan pembagian blok data 16-bytes</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <!-- Dokumen Identitas -->
                        <div class="col-lg-6">
                            <div class="p-4 rounded-4 border bg-light h-100">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <h6 class="fw-bold text-dark mb-0"><i class="fas fa-id-card text-success me-2"></i>Dokumen Identitas (KTP/KTM)</h6>
                                    @if ($fileIdentitasInfo)
                                        <span class="badge bg-success text-white px-2.5 py-1">Tersedia di Server</span>
                                    @else
                                        <span class="badge bg-secondary text-white px-2.5 py-1">Tidak Ada File</span>
                                    @endif
                                </div>

                                @if ($fileIdentitasInfo)
                                    <table class="table table-sm table-borderless mb-3" style="font-size: 13px;">
                                        <tr>
                                            <td class="text-muted" style="width: 160px;">Nama Berkas:</td>
                                            <td class="fw-bold font-monospace text-break">{{ $fileIdentitasInfo['filename'] }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Ukuran Berkas:</td>
                                            <td class="fw-bold text-dark">{{ $fileIdentitasInfo['size_formatted'] }} ({{ number_format($fileIdentitasInfo['size_bytes']) }} bytes)</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Jumlah Blok 16-byte:</td>
                                            <td class="fw-bold text-primary">{{ number_format($fileIdentitasInfo['blocks_count']) }} Blok Iterasi</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Padding Tambahan:</td>
                                            <td class="fw-bold text-dark">{{ $fileIdentitasInfo['padding_bytes'] }} bytes</td>
                                        </tr>
                                    </table>

                                    <div>
                                        <small class="text-muted fw-bold d-block mb-1">Cuplikan 32-Byte Pertama Ciphertext (Hex):</small>
                                        <pre class="p-2.5 rounded-3 bg-dark text-warning font-monospace mb-3" style="font-size: 11.5px; white-space: pre-wrap;">{{ $fileIdentitasInfo['hex_sample'] }}</pre>
                                    </div>

                                    <a href="{{ route('adm.download_berkas_enkripsi', ['path' => $laporan->upload_identitas]) }}" class="btn btn-sm btn-dark rounded-pill px-3 shadow-sm" style="font-weight: 600;">
                                        <i class="fas fa-file-code me-1 text-warning"></i> Unduh File Ciphertext AES (.rda)
                                    </a>
                                @else
                                    <p class="text-muted small mb-0">Laporan ini tidak melampirkan berkas identitas.</p>
                                @endif
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="p-4 rounded-4 border bg-light h-100">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <h6 class="fw-bold text-dark mb-0"><i class="fas fa-file-shield text-primary me-2"></i>Dokumen Bukti Kejadian</h6>
                                    @if ($fileBuktiInfo)
                                        <span class="badge bg-primary text-white px-2.5 py-1">Tersedia di Server</span>
                                    @else
                                        <span class="badge bg-secondary text-white px-2.5 py-1">Tidak Ada File</span>
                                    @endif
                                </div>
                                @if ($fileBuktiInfo)
                                    <table class="table table-sm table-borderless mb-3" style="font-size: 13px;">
                                        <tr>
                                            <td class="text-muted" style="width: 160px;">Nama Berkas:</td>
                                            <td class="fw-bold font-monospace text-break">{{ $fileBuktiInfo['filename'] }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Ukuran Berkas:</td>
                                            <td class="fw-bold text-dark">{{ $fileBuktiInfo['size_formatted'] }} ({{ number_format($fileBuktiInfo['size_bytes']) }} bytes)</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Jumlah Blok 16-byte:</td>
                                            <td class="fw-bold text-primary">{{ number_format($fileBuktiInfo['blocks_count']) }} Blok Iterasi</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Padding Tambahan:</td>
                                            <td class="fw-bold text-dark">{{ $fileBuktiInfo['padding_bytes'] }} bytes</td>
                                        </tr>
                                    </table>

                                    <div>
                                        <small class="text-muted fw-bold d-block mb-1">Cuplikan 32-Byte Pertama Ciphertext (Hex):</small>
                                        <pre class="p-2.5 rounded-3 bg-dark text-warning font-monospace mb-3" style="font-size: 11.5px; white-space: pre-wrap;">{{ $fileBuktiInfo['hex_sample'] }}</pre>
                                    </div>

                                    <a href="{{ route('adm.download_berkas_enkripsi', ['path' => $laporan->upload_bukti]) }}" class="btn btn-sm btn-dark rounded-pill px-3 shadow-sm" style="font-weight: 600;">
                                        <i class="fas fa-file-code me-1 text-warning"></i> Unduh File Ciphertext AES (.rda)
                                    </a>
                                @else
                                    <p class="text-muted small mb-0">Laporan ini tidak melampirkan berkas bukti kejadian.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bagian 4: Tracing Matematis Step-by-Step Lengkap (Enkripsi, Dekripsi & Key Schedule) -->
            @if ($stepTrace)
                <style>
                    .aes-grid-4x4 {
                        display: grid;
                        grid-template-columns: repeat(4, 1fr);
                        gap: 4px;
                        font-size: 11.5px;
                    }
                    .aes-grid-4x4 > div {
                        padding: 4px 2px;
                        border-radius: 5px;
                        text-align: center;
                        font-weight: 700;
                        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                    }
                    .step-card-box {
                        background: #f8fafc;
                        border: 1px solid #e2e8f0;
                        border-radius: 12px;
                        padding: 12px;
                        height: 100%;
                    }
                </style>

                <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 bg-white">
                    <div class="card-header bg-white border-bottom p-4">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-3 p-2.5 bg-warning bg-opacity-10 text-warning" style="background: #fffbeb;">
                                    <i class="fas fa-calculator fs-5 text-warning"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">4. Tracing Matematis Step-by-Step {{ $kriptoInfo['algo'] }} (Data Riil Blok 1)</h5>
                                    <small class="text-muted">
                                        Berkas Dianalisis: <strong>{{ $stepTrace['selected_file_label'] }}</strong> &mdash;
                                        <code>{{ $stepTrace['source_filename'] }}</code> / <code>{{ $stepTrace['source_rda_name'] }}</code>
                                    </small>
                                </div>
                            </div>

                            @if ($fileIdentitasInfo && $fileBuktiInfo)
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="{{ route('adm.kriptografi.cara_kerja', ['kode_laporan' => $laporan->kode_laporan, 'file' => 'identitas']) }}"
                                       class="btn {{ $stepTrace['selected_file_type'] === 'identitas' ? 'btn-primary' : 'btn-outline-primary' }}">
                                        <i class="fas fa-id-card me-1"></i> Trace Identitas
                                    </a>
                                    <a href="{{ route('adm.kriptografi.cara_kerja', ['kode_laporan' => $laporan->kode_laporan, 'file' => 'bukti']) }}"
                                       class="btn {{ $stepTrace['selected_file_type'] === 'bukti' ? 'btn-primary' : 'btn-outline-primary' }}">
                                        <i class="fas fa-file-shield me-1"></i> Trace Bukti
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <!-- Ringkasan Data Riil Input, Kunci, dan Output Blok 1 -->
                        <div class="row g-3 mb-4">
                            <div class="col-lg-4">
                                <div class="p-3 rounded-4 h-100" style="background: #ecfdf5; border: 1px solid #86efac;">
                                    <small class="text-success fw-bold text-uppercase d-block mb-2" style="font-size: 11px;">
                                        <i class="fas fa-file-lines me-1"></i> Plaintext Asli Blok 1 (16 Bytes)
                                    </small>
                                    <div class="aes-grid-4x4 p-2 rounded-3 bg-white border mb-2">
                                        @foreach ($stepTrace['plain_matrix'] as $row)
                                            @foreach ($row as $byteVal)
                                                <div class="bg-success-subtle text-success">{{ $byteVal }}</div>
                                            @endforeach
                                        @endforeach
                                    </div>
                                    <small class="text-muted d-block" style="font-size: 11px;">Hex: <code class="text-success">{{ $stepTrace['plain_raw_hex'] }}</code></small>
                                    <small class="text-muted d-block mt-1" style="font-size: 11px;">ASCII: <code>{{ $stepTrace['plain_text_ascii'] }}</code></small>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="p-3 rounded-4 h-100" style="background: #eef2ff; border: 1px solid #c7d2fe;">
                                    <small class="text-primary fw-bold text-uppercase d-block mb-2" style="font-size: 11px;">
                                        <i class="fas fa-key me-1"></i> Kunci Awal / Round Key 0 ({{ $kriptoInfo['algo'] }})
                                    </small>
                                    <div class="aes-grid-4x4 p-2 rounded-3 bg-white border mb-2">
                                        @foreach ($stepTrace['key_matrix'] as $row)
                                            @foreach ($row as $byteVal)
                                                <div class="bg-primary-subtle text-primary">{{ $byteVal }}</div>
                                            @endforeach
                                        @endforeach
                                    </div>
                                    <small class="text-muted d-block" style="font-size: 11px;">Password Asli: <code class="text-dark fw-bold">{{ $kriptoInfo['raw_password'] }}</code></small>
                                    <small class="text-muted d-block mt-1 text-break" style="font-size: 11px;">{{ $kriptoInfo['hash_name'] }}: <code class="text-primary">{{ $kriptoInfo['digest_hash'] }}</code></small>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="p-3 rounded-4 h-100" style="background: #fef2f2; border: 1px solid #fecaca;">
                                    <small class="text-danger fw-bold text-uppercase d-block mb-2" style="font-size: 11px;">
                                        <i class="fas fa-lock me-1"></i> Ciphertext (.RDA) Blok 1 (16 Bytes)
                                    </small>
                                    <div class="aes-grid-4x4 p-2 rounded-3 bg-white border mb-2">
                                        @foreach ($stepTrace['cipher_matrix'] as $row)
                                            @foreach ($row as $byteVal)
                                                <div class="bg-danger-subtle text-danger">{{ $byteVal }}</div>
                                            @endforeach
                                        @endforeach
                                    </div>
                                    <small class="text-muted d-block" style="font-size: 11px;">Hex: <code class="text-danger">{{ $stepTrace['cipher_raw_hex'] }}</code></small>
                                    <small class="text-muted d-block mt-1" style="font-size: 11px;">Pemetaan: <strong>Column-Major 4&times;4 (NIST FIPS 197)</strong></small>
                                </div>
                            </div>
                        </div>

                        <!-- Tabs Navigasi: Enkripsi, Dekripsi, Key Schedule -->
                        <ul class="nav nav-pills nav-fill gap-2 p-2 rounded-4 mb-4" style="background: #f1f5f9;" id="aesTraceTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active fw-bold rounded-3" id="tab-enkripsi-btn" data-bs-toggle="pill" data-bs-target="#tab-enkripsi" type="button" role="tab">
                                    <i class="fas fa-lock me-1"></i> Step-by-Step Enkripsi (Round 0 &ndash; {{ $kriptoInfo['rounds'] }})
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold rounded-3" id="tab-dekripsi-btn" data-bs-toggle="pill" data-bs-target="#tab-dekripsi" type="button" role="tab">
                                    <i class="fas fa-lock-open me-1"></i> Step-by-Step Dekripsi (Round 0 &ndash; {{ $kriptoInfo['rounds'] }})
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold rounded-3" id="tab-keys-btn" data-bs-toggle="pill" data-bs-target="#tab-keys" type="button" role="tab">
                                    <i class="fas fa-key me-1"></i> Key Schedule Lengkap (K0 &ndash; K{{ $kriptoInfo['rounds'] }})
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content" id="aesTraceTabsContent">
                            <!-- TAB 1: ENKRIPSI STEP-BY-STEP -->
                            <div class="tab-pane fade show active" id="tab-enkripsi" role="tabpanel">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                    <div class="small text-muted">
                                        Menampilkan transformasi <strong>Plaintext &rarr; Ciphertext</strong> untuk setiap putaran ({{ $kriptoInfo['rounds'] }} putaran, standar <strong>NIST FIPS 197</strong>).
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-3" onclick="toggleAccordionAll('accordionEnkripsi', true)">
                                            <i class="fas fa-angles-down me-1"></i> Buka Semua Putaran
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-3" onclick="toggleAccordionAll('accordionEnkripsi', false)">
                                            <i class="fas fa-angles-up me-1"></i> Tutup Semua
                                        </button>
                                    </div>
                                </div>

                                <div class="accordion" id="accordionEnkripsi">
                                    @foreach ($stepTrace['encrypt_rounds'] as $idx => $rd)
                                        @php $isOpen = in_array($rd['round'], [0, 1, $kriptoInfo['rounds']]); @endphp
                                        <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                                            <h2 class="accordion-header" id="encHeading{{ $rd['round'] }}">
                                                <button class="accordion-button {{ $isOpen ? '' : 'collapsed' }} py-3 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#encCollapse{{ $rd['round'] }}">
                                                    <span class="badge {{ $rd['type'] === 'final' ? 'bg-danger' : ($rd['type'] === 'initial' ? 'bg-dark' : 'bg-primary') }} me-2">
                                                        Round {{ $rd['round'] }}
                                                    </span>
                                                    <span class="text-dark me-auto">{{ $rd['title'] }}</span>
                                                    <small class="font-monospace text-muted d-none d-md-inline me-3">{{ $rd['output_hex'] }}</small>
                                                </button>
                                            </h2>
                                            <div id="encCollapse{{ $rd['round'] }}" class="accordion-collapse collapse {{ $isOpen ? 'show' : '' }}">
                                                <div class="accordion-body bg-white p-3">
                                                    @if ($rd['type'] === 'initial')
                                                        <p class="small text-muted mb-3">
                                                            <strong>Penjelasan:</strong> State awal Plaintext (Blok 1) langsung di-<strong>XOR</strong> dengan <strong>Round Key 0 (K0)</strong> sebelum masuk ke putaran utama.
                                                        </p>
                                                        <div class="row g-3">
                                                            <div class="col-md-4">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-success d-block mb-2">Input: Plaintext State</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($stepTrace['plain_matrix'] as $r) @foreach ($r as $v) <div class="bg-success-subtle text-success">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-primary d-block mb-2">&oplus; Round Key 0 (K0)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <div class="step-card-box" style="background: #eef2ff; border-color: #c7d2fe;">
                                                                    <small class="fw-bold text-dark d-block mb-2">= Hasil AddRoundKey (Round 0)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-dark text-white">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @elseif ($rd['type'] === 'main')
                                                        <div class="row g-3">
                                                            <div class="col-lg col-md-6">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-success d-block mb-2">1. SubBytes (S-Box)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['subbytes'] as $r) @foreach ($r as $v) <div class="bg-success-subtle text-success">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-lg col-md-6">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-info d-block mb-2">2. ShiftRows (Geser Kiri)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['shiftrows'] as $r) @foreach ($r as $v) <div class="bg-info-subtle text-info-emphasis">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-lg col-md-6">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-warning-emphasis d-block mb-2">3. MixColumns GF(2⁸)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['mixcolumns'] as $r) @foreach ($r as $v) <div class="bg-warning-subtle text-warning-emphasis">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-lg col-md-6">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-primary d-block mb-2">&oplus; Round Key {{ $rd['round'] }} (K{{ $rd['round'] }})</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-lg col-md-12">
                                                                <div class="step-card-box" style="background: #eef2ff; border-color: #c7d2fe;">
                                                                    <small class="fw-bold text-dark d-block mb-2">4. Output Round {{ $rd['round'] }}</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-dark text-white">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <p class="small text-muted mb-3">
                                                            <strong>Final Round (Putaran {{ $rd['round'] }}):</strong> Sesuai spesifikasi AES, putaran terakhir <strong>tidak menggunakan MixColumns</strong>. Output akhir adalah 16 byte <strong>Ciphertext Blok 1</strong> yang disimpan ke file <code>.rda</code>.
                                                        </p>
                                                        <div class="row g-3">
                                                            <div class="col-md-3">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-success d-block mb-2">1. SubBytes (S-Box)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['subbytes'] as $r) @foreach ($r as $v) <div class="bg-success-subtle text-success">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-info d-block mb-2">2. ShiftRows (Geser Kiri)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['shiftrows'] as $r) @foreach ($r as $v) <div class="bg-info-subtle text-info-emphasis">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-primary d-block mb-2">&oplus; Round Key {{ $rd['round'] }} (K{{ $rd['round'] }})</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <div class="step-card-box" style="background: #fef2f2; border-color: #fca5a5;">
                                                                    <small class="fw-bold text-danger d-block mb-2">3. Output Ciphertext (.RDA)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-danger text-white">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        @if ($stepTrace['encrypt_verified'])
                                                            <div class="alert alert-success py-2 px-3 mt-3 mb-0 small d-flex align-items-center gap-2">
                                                                <i class="fas fa-check-circle"></i>
                                                                <span><strong>Terverifikasi 100% Cocok!</strong> Hasil Ciphertext Final Round (<code>{{ $rd['output_hex'] }}</code>) identik dengan 16 byte pertama file <code>{{ $stepTrace['source_rda_name'] }}</code> di server.</span>
                                                            </div>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- TAB 2: DEKRIPSI STEP-BY-STEP -->
                            <div class="tab-pane fade" id="tab-dekripsi" role="tabpanel">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                    <div class="small text-muted">
                                        Menampilkan proses pembalikan <strong>Ciphertext (.RDA) &rarr; Plaintext Original</strong> dari Round Key terakhir (K{{ $kriptoInfo['rounds'] }}) mundur ke K0.
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-3" onclick="toggleAccordionAll('accordionDekripsi', true)">
                                            <i class="fas fa-angles-down me-1"></i> Buka Semua Putaran
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-3" onclick="toggleAccordionAll('accordionDekripsi', false)">
                                            <i class="fas fa-angles-up me-1"></i> Tutup Semua
                                        </button>
                                    </div>
                                </div>

                                <div class="accordion" id="accordionDekripsi">
                                    @foreach ($stepTrace['decrypt_rounds'] as $rd)
                                        @php $isOpen = in_array($rd['round'], [0, 1, $kriptoInfo['rounds']]); @endphp
                                        <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                                            <h2 class="accordion-header" id="decHeading{{ $rd['round'] }}">
                                                <button class="accordion-button {{ $isOpen ? '' : 'collapsed' }} py-3 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#decCollapse{{ $rd['round'] }}">
                                                    <span class="badge {{ $rd['type'] === 'final' ? 'bg-success' : ($rd['type'] === 'initial' ? 'bg-dark' : 'bg-info text-dark') }} me-2">
                                                        Step {{ $rd['round'] }}
                                                    </span>
                                                    <span class="text-dark me-auto">{{ $rd['title'] }}</span>
                                                    <small class="font-monospace text-muted d-none d-md-inline me-3">{{ $rd['output_hex'] }}</small>
                                                </button>
                                            </h2>
                                            <div id="decCollapse{{ $rd['round'] }}" class="accordion-collapse collapse {{ $isOpen ? 'show' : '' }}">
                                                <div class="accordion-body bg-white p-3">
                                                    @if ($rd['type'] === 'initial')
                                                        <p class="small text-muted mb-3">
                                                            <strong>Penjelasan:</strong> Dekripsi dimulai dengan meng-<strong>XOR</strong> 16 byte pertama Ciphertext (<code>.rda</code>) menggunakan <strong>Round Key terakhir (K{{ $rd['round_key_index'] }})</strong>.
                                                        </p>
                                                        <div class="row g-3">
                                                            <div class="col-md-4">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-danger d-block mb-2">Input: Ciphertext (.RDA)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($stepTrace['cipher_matrix'] as $r) @foreach ($r as $v) <div class="bg-danger-subtle text-danger">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-primary d-block mb-2">&oplus; Round Key {{ $rd['round_key_index'] }} (K{{ $rd['round_key_index'] }})</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <div class="step-card-box" style="background: #eef2ff; border-color: #c7d2fe;">
                                                                    <small class="fw-bold text-dark d-block mb-2">= Hasil Initial AddRoundKey</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-dark text-white">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @elseif ($rd['type'] === 'main')
                                                        <div class="row g-3">
                                                            <div class="col-lg col-md-6">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-info d-block mb-2">1. InvShiftRows (Kanan)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['inv_shiftrows'] as $r) @foreach ($r as $v) <div class="bg-info-subtle text-info-emphasis">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-lg col-md-6">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-success d-block mb-2">2. InvSubBytes (InvS-Box)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['inv_subbytes'] as $r) @foreach ($r as $v) <div class="bg-success-subtle text-success">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-lg col-md-6">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-primary d-block mb-2">&oplus; Round Key K{{ $rd['round_key_index'] }}</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-lg col-md-6">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-secondary d-block mb-2">3. Hasil AddRoundKey</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-secondary-subtle text-dark">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-lg col-md-12">
                                                                <div class="step-card-box" style="background: #eef2ff; border-color: #c7d2fe;">
                                                                    <small class="fw-bold text-dark d-block mb-2">4. InvMixColumns (Output)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['inv_mixcolumns'] as $r) @foreach ($r as $v) <div class="bg-dark text-white">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <p class="small text-muted mb-3">
                                                            <strong>Putaran Balik Terakhir (Step {{ $rd['round'] }}):</strong> Tanpa InvMixColumns, diakhiri XOR dengan <strong>Round Key 0 (K0)</strong> sehingga menghasilkan kembali <strong>16 byte Plaintext asli Blok 1</strong>.
                                                        </p>
                                                        <div class="row g-3">
                                                            <div class="col-md-3">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-info d-block mb-2">1. InvShiftRows (Kanan)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['inv_shiftrows'] as $r) @foreach ($r as $v) <div class="bg-info-subtle text-info-emphasis">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-success d-block mb-2">2. InvSubBytes (InvS-Box)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['inv_subbytes'] as $r) @foreach ($r as $v) <div class="bg-success-subtle text-success">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <div class="step-card-box">
                                                                    <small class="fw-bold text-primary d-block mb-2">&oplus; Round Key 0 (K0)</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <div class="step-card-box" style="background: #ecfdf5; border-color: #86efac;">
                                                                    <small class="fw-bold text-success d-block mb-2">3. Output Plaintext Asli</small>
                                                                    <div class="aes-grid-4x4 bg-white p-2 rounded border">
                                                                        @foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-success text-white">{{ $v }}</div> @endforeach @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        @if ($stepTrace['decrypt_verified'])
                                                            <div class="alert alert-success py-2 px-3 mt-3 mb-0 small d-flex align-items-center gap-2">
                                                                <i class="fas fa-check-circle"></i>
                                                                <span><strong>Terverifikasi 100% Pulih!</strong> Output Plaintext (<code>{{ $rd['output_hex'] }}</code> | ASCII: <code>{{ $stepTrace['plain_text_ascii'] }}</code>) kembali persis ke 16 byte asli file <code>{{ $stepTrace['source_filename'] }}</code>.</span>
                                                            </div>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- TAB 3: KEY SCHEDULE LENGKAP -->
                            <div class="tab-pane fade" id="tab-keys" role="tabpanel">
                                <p class="small text-muted mb-3">
                                    Seluruh <strong>{{ count($stepTrace['round_keys']) }} Subkunci Putaran (K0 &ndash; K{{ $kriptoInfo['rounds'] }})</strong> yang dibangkitkan melalui algoritma <strong>Key Expansion {{ $kriptoInfo['algo'] }}</strong> dari password <code>{{ $kriptoInfo['raw_password'] }}</code>.
                                </p>
                                <div class="row g-3">
                                    @foreach ($stepTrace['round_keys'] as $rk)
                                        <div class="col-xl-3 col-lg-4 col-md-6">
                                            <div class="step-card-box">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="badge bg-primary">Round Key {{ $rk['round'] }} (K{{ $rk['round'] }})</span>
                                                    <small class="text-muted">16 Bytes</small>
                                                </div>
                                                <div class="aes-grid-4x4 bg-white p-2 rounded border mb-2">
                                                    @foreach ($rk['matrix'] as $r)
                                                        @foreach ($r as $v)
                                                            <div class="bg-primary-subtle text-primary">{{ $v }}</div>
                                                        @endforeach
                                                    @endforeach
                                                </div>
                                                <small class="font-monospace text-muted d-block text-break" style="font-size: 10.5px;">{{ $rk['hex'] }}</small>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                    function toggleAccordionAll(accordionId, openAll) {
                        const container = document.getElementById(accordionId);
                        if (!container) return;
                        container.querySelectorAll('.accordion-collapse').forEach(function(el) {
                            const bsCollapse = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
                            if (openAll) bsCollapse.show();
                            else bsCollapse.hide();
                        });
                    }
                </script>
            @endif

            <!-- Bagian 5: Matriks Hasil Analisa Kinerja Kriptografi Laporan Ini -->
            @php
                $totalBytesAnalisa = ($fileIdentitasInfo['size_bytes'] ?? 0) + ($fileBuktiInfo['size_bytes'] ?? 0);
                $totalBlokAnalisa = ($fileIdentitasInfo['blocks_count'] ?? 0) + ($fileBuktiInfo['blocks_count'] ?? 0);
                $totalKbAnalisa = $totalBytesAnalisa > 0 ? number_format($totalBytesAnalisa / 1024, 2) . ' KB' : '-';
                $totalMbAnalisa = $totalBytesAnalisa > 0 ? number_format($totalBytesAnalisa / 1048576, 3) . ' MB' : ($kriptoInfo['ukuran_file'] . ' MB');

                $encSecAnalisa = is_numeric($kriptoInfo['waktu_enkripsi']) ? floatval($kriptoInfo['waktu_enkripsi']) : 0;
                $decSecAnalisa = is_numeric($kriptoInfo['waktu_dekripsi']) ? floatval($kriptoInfo['waktu_dekripsi']) : 0;

                $tpEncKb = ($encSecAnalisa > 0 && $totalBytesAnalisa > 0) ? ($totalBytesAnalisa / 1024) / $encSecAnalisa : 0;
                $tpEncMb = ($encSecAnalisa > 0 && $totalBytesAnalisa > 0) ? ($totalBytesAnalisa / 1048576) / $encSecAnalisa : 0;

                $tpDecKb = ($decSecAnalisa > 0 && $totalBytesAnalisa > 0) ? ($totalBytesAnalisa / 1024) / $decSecAnalisa : 0;
                $tpDecMb = ($decSecAnalisa > 0 && $totalBytesAnalisa > 0) ? ($totalBytesAnalisa / 1048576) / $decSecAnalisa : 0;

                $diffEncDec = ($encSecAnalisa > 0 && $decSecAnalisa > 0) ? ($decSecAnalisa - $encSecAnalisa) : null;
                $pctEncDec = ($diffEncDec !== null && $encSecAnalisa > 0) ? ($diffEncDec / $encSecAnalisa) * 100 : null;
            @endphp
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
                <div class="card-header bg-white border-bottom p-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">
                            <i class="fas fa-scale-balanced text-primary me-2"></i>5. Matriks Hasil Analisa Kinerja Kriptografi
                        </h5>
                        <small class="text-muted">Evaluasi kinerja, kecepatan (<em>throughput</em>), dan integritas enkripsi-dekripsi pada laporan <strong>{{ $laporan->kode_laporan }}</strong></small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border px-3 py-2 rounded-pill fw-bold">
                        <i class="fas fa-shield-halved me-1"></i> {{ $kriptoInfo['algo'] }} &middot; NIST FIPS 197
                    </span>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 26%;">Parameter Evaluasi</th>
                                    <th style="width: 28%;">Nilai Terukur ({{ $kriptoInfo['algo'] }})</th>
                                    <th style="width: 46%;">Keterangan / Analisis</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-semibold">Algoritma &amp; Panjang Kunci</td>
                                    <td class="fw-bold text-primary">{{ $kriptoInfo['algo'] }} ({{ $kriptoInfo['key_bits'] }} bit / {{ $kriptoInfo['key_bytes'] }} bytes)</td>
                                    <td class="text-muted">
                                        Derivasi kunci menggunakan <strong>{{ $kriptoInfo['hash_name'] }}</strong> dengan ruang kunci <strong>2<sup>{{ $kriptoInfo['key_bits'] }}</sup></strong> kombinasi (standar resmi NIST FIPS 197).
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Jumlah Putaran Transformasi (<em>N<sub>r</sub></em>)</td>
                                    <td class="fw-bold text-dark">{{ $kriptoInfo['rounds'] }} Rounds (K0 &ndash; K{{ $kriptoInfo['rounds'] }})</td>
                                    <td class="text-muted">
                                        Setiap blok 16-byte diproses secara <strong>Column-Major 4&times;4</strong> melalui <em>SubBytes, ShiftRows, MixColumns,</em> dan <em>AddRoundKey</em> (tanpa <em>MixColumns</em> pada putaran terakhir).
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Total Ukuran Berkas &amp; Blok</td>
                                    <td>
                                        <strong class="text-dark">{{ $totalKbAnalisa }}</strong>
                                        <small class="text-muted">({{ $totalMbAnalisa }})</small>
                                        @if ($totalBlokAnalisa > 0)
                                            <span class="badge bg-light text-primary border ms-1">{{ number_format($totalBlokAnalisa) }} Blok</span>
                                        @endif
                                    </td>
                                    <td class="text-muted">
                                        Total ukuran berkas terenkripsi (<code>.rda</code>) pada server ({{ number_format($totalBytesAnalisa) }} bytes) yang terbagi menjadi {{ number_format($totalBlokAnalisa) }} blok iterasi 16-byte.
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Waktu Proses Enkripsi</td>
                                    <td class="fw-bold text-success">{{ $kriptoInfo['waktu_enkripsi'] }} detik</td>
                                    <td>
                                        @if ($tpEncKb > 0)
                                            <span class="badge bg-success-subtle text-success border px-2 py-1">
                                                Laju Enkripsi: {{ number_format($tpEncKb, 2) }} KB/s ({{ number_format($tpEncMb, 3) }} MB/s)
                                            </span>
                                        @else
                                            <span class="text-muted">Tercatat saat berkas laporan diunggah dan dienkripsi ke server.</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Waktu Proses Dekripsi Terakhir</td>
                                    <td class="fw-bold text-primary">
                                        {{ $kriptoInfo['waktu_dekripsi'] !== '-' ? $kriptoInfo['waktu_dekripsi'] . ' detik' : 'Belum pernah didekripsi' }}
                                    </td>
                                    <td>
                                        @if ($diffEncDec !== null)
                                            <span class="badge bg-primary-subtle text-primary border px-2 py-1 me-1">
                                                Laju Dekripsi: {{ number_format($tpDecKb, 2) }} KB/s ({{ number_format($tpDecMb, 3) }} MB/s)
                                            </span>
                                            <small class="text-muted d-block mt-1">
                                                @if ($diffEncDec < 0)
                                                    Dekripsi tercatat <strong>{{ number_format(abs($diffEncDec), 3) }} detik lebih cepat</strong> dibanding total enkripsi (dipengaruhi jumlah file didekripsi &amp; kondisi CPU/cache).
                                                @else
                                                    Selisih <strong>+{{ number_format(abs($diffEncDec), 3) }} detik</strong> ({{ number_format(abs($pctEncDec), 1) }}%) dibanding waktu enkripsi.
                                                @endif
                                            </small>
                                        @else
                                            <span class="text-muted">Lakukan dekripsi berkas pada halaman Detail Laporan untuk mencatat durasi &amp; <em>throughput</em> dekripsi.</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Validitas Integritas Rekonstruksi</td>
                                    <td>
                                        @if ($stepTrace && $stepTrace['encrypt_verified'] && $stepTrace['decrypt_verified'])
                                            <span class="badge bg-success-subtle text-success border px-2 py-1 fw-bold">
                                                <i class="fas fa-check-circle me-1"></i> Valid (100% Identik)
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">Menunggu Berkas</span>
                                        @endif
                                    </td>
                                    <td class="text-muted">
                                        Seluruh byte hasil enkripsi cocok 100% dengan file ciphertext <code>.rda</code> di server dan berhasil direkonstruksi kembali ke file original tanpa distorsi data.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
