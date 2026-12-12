@extends('layouts.Admin.adm')

@section('content')
<style>
    .btn-action-gray {
        background: #f1f5f9 !important;
        color: #475569 !important;
        border: 1px solid #cbd5e1 !important;
        font-weight: 600 !important;
        font-size: 12px !important;
        padding: 5px 14px !important;
        border-radius: 20px !important;
        transition: all 0.2s ease !important;
        display: inline-flex;
        align-items: center;
    }
    .btn-action-gray:hover, 
    .btn-action-gray:focus, 
    .btn-action-gray[aria-expanded="true"] {
        background: #e2e8f0 !important;
        color: #1e293b !important;
        border-color: #94a3b8 !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08) !important;
    }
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
<div id="content" class="main-content">
    <div class="page-content">
        <div class="container-fluid">
            @include('layouts.Admin.breadcrumbs')
            <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #312e81 100%); color: #ffffff;">
                <div class="card-body p-4 p-md-5 position-relative overflow-hidden">
                    <div class="row align-items-center">
                        <div class="col-lg-8">
                            <div class="badge px-3 py-1 mb-3 rounded-pill bg-white text-primary fw-bold" style="font-size: 11.5px; letter-spacing: 0.5px;">
                                <i class="fas fa-flask-vial me-1 text-primary"></i> BENCHMARK & PENGUJIAN ALGORITMA
                            </div>
                            <h3 class="fw-bold mb-2 text-white">Laboratorium Uji Enkripsi & Dekripsi AES</h3>
                            <p class="text-white-50 mb-0" style="font-size: 14.5px; line-height: 1.6;">
                                Modul pengujian empiris untuk mengukur kecepatan pemrosesan (<em>throughput</em> KB/detik &amp; MB/detik), durasi waktu komputasi, dan validitas integritas rekonstruksi berkas biner antara <strong>AES-128 bit (10 Putaran)</strong> vs <strong>AES-256 bit (14 Putaran)</strong> secara realtime.
                            </p>
                        </div>
                        <div class="col-lg-4 text-center text-lg-end mt-4 mt-lg-0">
                            <div class="d-inline-flex flex-column p-3 rounded-4" style="background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(8px); border: 1px solid rgba(255, 255, 255, 0.15);">
                                <span class="text-xs text-uppercase text-white-50 fw-semibold">Algoritma Aktif Sistem:</span>
                                <span class="fw-bold fs-5 text-warning">{{ $activeAlgo }}</span>
                                <small class="text-white-50">Pengaturan CRS LLDIKTI III</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @include('components.alert')
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-3 p-2 d-flex align-items-center justify-content-center" style="background: #eef2ff; color: #4f46e5; width: 40px; height: 40px;">
                            <i class="fas fa-file-arrow-up fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-0">Parameter Pengujian Berkas</h5>
                            <small class="text-muted">Pilih dokumen riil (PDF, PNG, JPG, ZIP) untuk dilakukan benchmark komparatif</small>
                        </div>
                    </div>
                    <form id="benchmarkForm" action="{{ route('adm.proses_pengujian_kriptografi') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label fw-bold text-dark">Berkas Dokumen Uji <span class="text-danger">*</span></label>
                                <input type="file" id="testFileInput" name="test_file" class="form-control" required accept=".pdf,.png,.jpeg,.jpg,.zip,.txt,.docx">
                                <small class="text-muted">Maksimal ukuran berkas 5 MB untuk simulasi cepat.</small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold text-dark">Kunci / Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-key text-muted"></i></span>
                                    <input type="text" id="passwordInput" name="password_kunci" class="form-control font-monospace" required placeholder="Contoh: CRS2026Rahasia" value="{{ old('password_kunci', 'CRS2026UjiKripto') }}">
                                </div>
                                <small class="text-muted">Digunakan untuk derivasi round keys.</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-dark">Mode Benchmark</label>
                                <select name="mode_pengujian" id="modePengujianSelect" class="form-select">
                                    <option value="both" {{ (old('mode_pengujian', $mode ?? 'both')) === 'both' ? 'selected' : '' }}>Komparasi Keduanya (AES-128 vs AES-256)</option>
                                    <option value="aes128" {{ (old('mode_pengujian', $mode ?? '')) === 'aes128' ? 'selected' : '' }}>Hanya AES-128 bit (10 Rounds)</option>
                                    <option value="aes256" {{ (old('mode_pengujian', $mode ?? '')) === 'aes256' ? 'selected' : '' }}>Hanya AES-256 bit (14 Rounds)</option>
                                </select>
                                <small class="text-muted">Pilih perbandingan simultan atau spesifik.</small>
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <button type="submit" id="btnSubmitBenchmark" class="btn btn-primary px-4 py-2 rounded-pill fw-bold shadow-sm" style="background: #4f46e5; border-color: #4f46e5;">
                                <i class="fas fa-play me-1"></i> Mulai Eksekusi Pengujian
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Realtime Processing Visualizer -->
            <div class="modal fade" id="modalProcessing" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden" style="background: #0f172a; color: #fff;">
                        <div class="modal-header border-0 pb-0 pt-4 px-4">
                            <div class="d-flex align-items-center gap-3">
                                <div class="spinner-border text-primary" role="status" style="width: 2.2rem; height: 2.2rem; border-width: 3px;">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <div>
                                    <h5 class="modal-title fw-bold text-white mb-0" id="procModalTitle">Pemrosesan Komputasi Kriptografi Riil</h5>
                                    <small class="text-white-50" id="procModalSubtitle">Mengurai blok 16-byte & mengeksekusi transformasi round AES (NIST FIPS 197)...</small>
                                </div>
                            </div>
                        </div>
                        <div class="modal-body p-4">
                            <div class="row g-2 mb-3">
                                <div class="col-3 text-center">
                                    <div id="stepRead" class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-center align-items-center" style="background: rgba(255,255,255,0.05); border-color: rgba(255,255,255,0.12) !important; transition: all 0.3s ease;">
                                        <i class="fas fa-file-code d-block mb-2 text-info fs-5"></i>
                                        <small class="text-white fw-bold d-block mb-1" style="font-size: 11.5px;">1. File Stream</small>
                                        <span id="badgeStepRead" class="badge bg-secondary rounded-pill" style="font-size: 10px;">Menunggu</span>
                                    </div>
                                </div>
                                <div class="col-3 text-center">
                                    <div id="stepKey" class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-center align-items-center" style="background: rgba(255,255,255,0.05); border-color: rgba(255,255,255,0.12) !important; transition: all 0.3s ease;">
                                        <i class="fas fa-key d-block mb-2 text-warning fs-5"></i>
                                        <small class="text-white fw-bold d-block mb-1" style="font-size: 11.5px;">2. Key Expansion</small>
                                        <span id="badgeStepKey" class="badge bg-secondary rounded-pill" style="font-size: 10px;">Menunggu</span>
                                    </div>
                                </div>
                                <div class="col-3 text-center">
                                    <div id="stepEnc" class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-center align-items-center" style="background: rgba(255,255,255,0.05); border-color: rgba(255,255,255,0.12) !important; transition: all 0.3s ease;">
                                        <i class="fas fa-lock d-block mb-2 text-primary fs-5"></i>
                                        <small class="text-white fw-bold d-block mb-1" style="font-size: 11.5px;">3. Enkripsi AES</small>
                                        <span id="badgeStepEnc" class="badge bg-secondary rounded-pill" style="font-size: 10px;">Menunggu</span>
                                    </div>
                                </div>
                                <div class="col-3 text-center">
                                    <div id="stepDec" class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-center align-items-center" style="background: rgba(255,255,255,0.05); border-color: rgba(255,255,255,0.12) !important; transition: all 0.3s ease;">
                                        <i class="fas fa-lock-open d-block mb-2 text-success fs-5"></i>
                                        <small class="text-white fw-bold d-block mb-1" style="font-size: 11.5px;">4. Dekripsi &amp; Uji</small>
                                        <span id="badgeStepDec" class="badge bg-secondary rounded-pill" style="font-size: 10px;">Menunggu</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Preview 16-Byte Riil Blok 1 Berkas -->
                            <div class="p-2 px-3 rounded-3 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.1); font-size: 11.5px;">
                                <span class="text-white-50"><i class="fas fa-microchip text-info me-1"></i> Blok 1 Input (16-Byte Hex):</span>
                                <code class="text-info fw-bold font-monospace" id="procBlock1Hex">Membaca header berkas...</code>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-xs text-white-50 fw-semibold" id="procStatusText">Menyiapkan memori buffer berkas...</span>
                                    <span class="text-xs fw-bold text-warning font-monospace" id="procTimerText">0.00 dtk</span>
                                </div>
                                <div class="progress rounded-pill" style="height: 12px; background: rgba(255,255,255,0.1);">
                                    <div id="procProgressBar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 10%; background: linear-gradient(90deg, #4f46e5, #06b6d4); transition: width 0.4s ease;"></div>
                                </div>
                            </div>
                            <div class="p-3 rounded-3 font-monospace" id="liveConsoleBox" style="background: #020617; border: 1px solid rgba(255,255,255,0.15); height: 200px; overflow-y: auto; font-size: 11.5px; line-height: 1.6;">
                                <div class="text-success"><span class="text-white-50">[INIT]</span> Inisialisasi engine pengujian AES (NIST FIPS 197)...</div>
                                <div id="liveConsoleLog"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @if (isset($results) && !empty($results))
                <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: #f8fafc; border: 1px solid #e2e8f0 !important;">
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-dark mb-3"><i class="fas fa-circle-info text-info me-2"></i>Metadata Berkas Pengujian</h6>
                        <div class="row g-3 text-center">
                            <div class="col-md-3 col-6">
                                <div class="p-3 bg-white rounded-3 border">
                                    <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 11px;">Nama Berkas</small>
                                    <span class="fw-bold text-dark text-truncate d-block" title="{{ $fileMetadata['nama_file'] }}">{{ $fileMetadata['nama_file'] }}</span>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="p-3 bg-white rounded-3 border">
                                    <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 11px;">Ukuran Berkas</small>
                                    <span class="fw-bold text-primary">{{ $fileMetadata['ukuran_kb'] }} ({{ $fileMetadata['ukuran_mb'] }})</span>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="p-3 bg-white rounded-3 border">
                                    <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 11px;">Total Blok (16-Byte)</small>
                                    <span class="fw-bold text-indigo" style="color: #4f46e5;">{{ number_format($fileMetadata['total_blok_16']) }} Blok</span>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="p-3 bg-white rounded-3 border">
                                    <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 11px;">Kunci Plaintext</small>
                                    <span class="fw-bold text-dark font-monospace">{{ $fileMetadata['password_kunci'] }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kartu Perbandingan Algoritma -->
                <div class="row g-4 mb-4">
                    @if (isset($results['aes128']))
                        <div class="{{ isset($results['aes256']) ? 'col-lg-6' : 'col-12' }}">
                            <div class="card border-0 shadow-sm h-100 rounded-4" style="border-top: 4px solid #3b82f6 !important;">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle p-2 bg-primary-subtle text-primary">
                                                <i class="fas fa-lock fs-5"></i>
                                            </div>
                                            <div>
                                                <h5 class="fw-bold text-dark mb-0">{{ $results['aes128']['nama_algoritma'] }}</h5>
                                                <small class="text-muted">{{ $results['aes128']['jumlah_putaran'] }} | Kunci {{ $results['aes128']['panjang_kunci'] }}</small>
                                            </div>
                                        </div>
                                        <span class="badge bg-primary px-3 py-2 rounded-pill">10 Rounds</span>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <div class="p-3 rounded-3" style="background: #eff6ff;">
                                                <small class="text-secondary fw-semibold d-block">Waktu Enkripsi</small>
                                                <h4 class="fw-bold text-primary mb-0 mt-1">{{ $results['aes128']['waktu_enkripsi'] }} <small class="fs-6 text-muted">detik</small></h4>
                                                <small class="text-muted" style="font-size: 11px;">Laju: {{ $results['aes128']['throughput_enc'] }} MB/s</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-3 rounded-3" style="background: #f0fdf4;">
                                                <small class="text-secondary fw-semibold d-block">Waktu Dekripsi</small>
                                                <h4 class="fw-bold text-success mb-0 mt-1">{{ $results['aes128']['waktu_dekripsi'] }} <small class="fs-6 text-muted">detik</small></h4>
                                                <small class="text-muted" style="font-size: 11px;">Pemulihan kembali</small>
                                            </div>
                                        </div>
                                    </div>

                                    <ul class="list-group list-group-flush mb-3" style="font-size: 13px;">
                                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                            <span class="text-muted">Total Durasi (Enc + Dec):</span>
                                            <span class="fw-bold text-dark">{{ $results['aes128']['total_waktu'] }} detik</span>
                                        </li>
                                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                            <span class="text-muted">Validasi Integritas Rekonstruksi:</span>
                                            <span class="badge bg-success-subtle text-success px-2 py-1 fw-bold">
                                                <i class="fas fa-check-circle me-1"></i> {{ $results['aes128']['integritas'] }}
                                            </span>
                                        </li>
                                    </ul>

                                    <div class="p-2 rounded-3 bg-light border mb-3">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <small class="text-muted text-uppercase fw-bold" style="font-size: 10px;">Cuplikan 32-Byte Ciphertext (HEX):</small>
                                            <div class="d-flex gap-1">
                                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 rounded-pill" style="font-size: 10px;" onclick="downloadCipherFile('aes128')">
                                                    <i class="fas fa-file-shield me-1"></i> Unduh Berkas Terenkripsi (.rda)
                                                </button>
                                                <button type="button" class="btn btn-xs btn-outline-success py-0 px-2 rounded-pill" style="font-size: 10px;" onclick="downloadPlainFile('aes128')">
                                                    <i class="fas fa-file-circle-check me-1"></i> Unduh Berkas Terdekripsi
                                                </button>
                                            </div>
                                        </div>
                                        <code class="text-primary small d-block text-break font-monospace" style="font-size: 11px;">{{ $results['aes128']['sample_cipher_hex'] }}</code>
                                    </div>

                                    <!-- Visualisasi Real Data State Matrix 4x4 Blok Pertama (Tab Enkripsi vs Dekripsi) -->
                                    @if (isset($results['aes128']['cipher_matrix']))
                                        <div class="border rounded-3 p-3 bg-white">
                                            <ul class="nav nav-pills nav-fill mb-2 p-1 bg-light rounded-pill" id="pills-tab-128" role="tablist" style="font-size: 11px;">
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link active rounded-pill py-1 px-2 fw-bold" id="pills-enc-128-tab" data-bs-toggle="pill" data-bs-target="#pills-enc-128" type="button" role="tab">
                                                        <i class="fas fa-lock me-1"></i> Visualisasi Enkripsi
                                                    </button>
                                                </li>
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link rounded-pill py-1 px-2 fw-bold text-success" id="pills-dec-128-tab" data-bs-toggle="pill" data-bs-target="#pills-dec-128" type="button" role="tab">
                                                        <i class="fas fa-unlock-keyhole me-1"></i> Visualisasi Dekripsi
                                                    </button>
                                                </li>
                                            </ul>

                                            <div class="tab-content" id="pills-tabContent-128">
                                                <!-- Tab Enkripsi -->
                                                <div class="tab-pane fade show active" id="pills-enc-128" role="tabpanel">
                                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                                        <span class="text-xs fw-bold text-uppercase text-secondary">Proses Enkripsi: Plaintext &rarr; Ciphertext</span>
                                                        <span class="badge bg-primary-subtle text-primary" style="font-size: 9.5px;">10 Putaran (Nr = 10)</span>
                                                    </div>
                                                    <div class="row g-2 text-center">
                                                        <div class="col-6">
                                                            <small class="text-muted fw-bold d-block mb-1" style="font-size: 10px;">Plaintext Awal</small>
                                                            <table class="table table-bordered text-center mb-0 font-monospace" style="font-size: 10.5px; background: #f8fafc;">
                                                                <tbody>
                                                                    @foreach ($results['aes128']['plain_matrix'] as $row)
                                                                        <tr>
                                                                            @foreach ($row as $byteHex)
                                                                                <td class="p-1 text-dark" style="background: #f1f5f9; width: 25%;">{{ $byteHex }}</td>
                                                                            @endforeach
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-primary fw-bold d-block mb-1" style="font-size: 10px;">Ciphertext Terenkripsi</small>
                                                            <table class="table table-bordered text-center mb-0 font-monospace" style="font-size: 10.5px; background: #eff6ff;">
                                                                <tbody>
                                                                    @foreach ($results['aes128']['cipher_matrix'] as $row)
                                                                        <tr>
                                                                            @foreach ($row as $byteHex)
                                                                                <td class="p-1 fw-bold text-primary" style="background: #dbeafe; width: 25%;">{{ $byteHex }}</td>
                                                                            @endforeach
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                    <small class="text-muted d-block text-center mt-2" style="font-size: 9.5px;">
                                                        <i class="fas fa-arrows-rotate text-primary me-1"></i> Transformasi: <code>AddRoundKey &rarr; (SubBytes &rarr; ShiftRows &rarr; MixColumns &rarr; AddRoundKey)&times;9 &rarr; Final Round</code>
                                                    </small>
                                                </div>

                                                <!-- Tab Dekripsi -->
                                                <div class="tab-pane fade" id="pills-dec-128" role="tabpanel">
                                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                                        <span class="text-xs fw-bold text-uppercase text-success">Proses Dekripsi: Ciphertext &rarr; Plaintext</span>
                                                        <span class="badge bg-success-subtle text-success" style="font-size: 9.5px;">10 Putaran Balik (Inv)</span>
                                                    </div>
                                                    <div class="row g-2 text-center">
                                                        <div class="col-6">
                                                            <small class="text-secondary fw-bold d-block mb-1" style="font-size: 10px;">Ciphertext Masukan</small>
                                                            <table class="table table-bordered text-center mb-0 font-monospace" style="font-size: 10.5px; background: #f8fafc;">
                                                                <tbody>
                                                                    @foreach ($results['aes128']['cipher_matrix'] as $row)
                                                                        <tr>
                                                                            @foreach ($row as $byteHex)
                                                                                <td class="p-1 text-secondary" style="background: #f1f5f9; width: 25%;">{{ $byteHex }}</td>
                                                                            @endforeach
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-success fw-bold d-block mb-1" style="font-size: 10px;">Plaintext Pulih (100%)</small>
                                                            <table class="table table-bordered text-center mb-0 font-monospace" style="font-size: 10.5px; background: #f0fdf4;">
                                                                <tbody>
                                                                    @foreach ($results['aes128']['plain_matrix'] as $row)
                                                                        <tr>
                                                                            @foreach ($row as $byteHex)
                                                                                <td class="p-1 fw-bold text-success" style="background: #dcfce7; width: 25%;">{{ $byteHex }}</td>
                                                                            @endforeach
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                    <small class="text-muted d-block text-center mt-2" style="font-size: 9.5px;">
                                                        <i class="fas fa-check-double text-success me-1"></i> Transformasi Balik: <code>InvShiftRows &rarr; InvSubBytes &rarr; AddRoundKey &rarr; InvMixColumns</code> (Byte identik terpulihkan sempurna)
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (isset($results['aes256']))
                        <div class="{{ isset($results['aes128']) ? 'col-lg-6' : 'col-12' }}">
                            <div class="card border-0 shadow-sm h-100 rounded-4" style="border-top: 4px solid #10b981 !important;">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle p-2 bg-success-subtle text-success">
                                                <i class="fas fa-shield-halved fs-5"></i>
                                            </div>
                                            <div>
                                                <h5 class="fw-bold text-dark mb-0">{{ $results['aes256']['nama_algoritma'] }}</h5>
                                                <small class="text-muted">{{ $results['aes256']['jumlah_putaran'] }} | Kunci {{ $results['aes256']['panjang_kunci'] }}</small>
                                            </div>
                                        </div>
                                        <span class="badge bg-success px-3 py-2 rounded-pill">14 Rounds</span>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <div class="p-3 rounded-3" style="background: #ecfdf5;">
                                                <small class="text-secondary fw-semibold d-block">Waktu Enkripsi</small>
                                                <h4 class="fw-bold text-success mb-0 mt-1">{{ $results['aes256']['waktu_enkripsi'] }} <small class="fs-6 text-muted">detik</small></h4>
                                                <small class="text-muted" style="font-size: 11px;">Laju: {{ $results['aes256']['throughput_enc'] }} MB/s</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-3 rounded-3" style="background: #f0fdf4;">
                                                <small class="text-secondary fw-semibold d-block">Waktu Dekripsi</small>
                                                <h4 class="fw-bold text-success mb-0 mt-1">{{ $results['aes256']['waktu_dekripsi'] }} <small class="fs-6 text-muted">detik</small></h4>
                                                <small class="text-muted" style="font-size: 11px;">Pemulihan kembali</small>
                                            </div>
                                        </div>
                                    </div>

                                    <ul class="list-group list-group-flush mb-3" style="font-size: 13px;">
                                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                            <span class="text-muted">Total Durasi (Enc + Dec):</span>
                                            <span class="fw-bold text-dark">{{ $results['aes256']['total_waktu'] }} detik</span>
                                        </li>
                                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                            <span class="text-muted">Validasi Integritas Rekonstruksi:</span>
                                            <span class="badge bg-success-subtle text-success px-2 py-1 fw-bold">
                                                <i class="fas fa-check-circle me-1"></i> {{ $results['aes256']['integritas'] }}
                                            </span>
                                        </li>
                                    </ul>

                                    <div class="p-2 rounded-3 bg-light border mb-3">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <small class="text-muted text-uppercase fw-bold" style="font-size: 10px;">Cuplikan 32-Byte Ciphertext (HEX):</small>
                                            <div class="d-flex gap-1">
                                                <button type="button" class="btn btn-xs btn-outline-success py-0 px-2 rounded-pill" style="font-size: 10px;" onclick="downloadCipherFile('aes256')">
                                                    <i class="fas fa-file-shield me-1"></i> Unduh Berkas Terenkripsi (.rda)
                                                </button>
                                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 rounded-pill" style="font-size: 10px;" onclick="downloadPlainFile('aes256')">
                                                    <i class="fas fa-file-circle-check me-1"></i> Unduh Berkas Terdekripsi
                                                </button>
                                            </div>
                                        </div>
                                        <code class="text-success small d-block text-break font-monospace" style="font-size: 11px;">{{ $results['aes256']['sample_cipher_hex'] }}</code>
                                    </div>
                                    @if (isset($results['aes256']['cipher_matrix']))
                                        <div class="border rounded-3 p-3 bg-white">
                                            <ul class="nav nav-pills nav-fill mb-2 p-1 bg-light rounded-pill" id="pills-tab-256" role="tablist" style="font-size: 11px;">
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link active rounded-pill py-1 px-2 fw-bold" id="pills-enc-256-tab" data-bs-toggle="pill" data-bs-target="#pills-enc-256" type="button" role="tab">
                                                        <i class="fas fa-lock me-1"></i> Visualisasi Enkripsi
                                                    </button>
                                                </li>
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link rounded-pill py-1 px-2 fw-bold text-success" id="pills-dec-256-tab" data-bs-toggle="pill" data-bs-target="#pills-dec-256" type="button" role="tab">
                                                        <i class="fas fa-unlock-keyhole me-1"></i> Visualisasi Dekripsi
                                                    </button>
                                                </li>
                                            </ul>
                                            <div class="tab-content" id="pills-tabContent-256">
                                                <div class="tab-pane fade show active" id="pills-enc-256" role="tabpanel">
                                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                                        <span class="text-xs fw-bold text-uppercase text-secondary">Proses Enkripsi: Plaintext &rarr; Ciphertext</span>
                                                        <span class="badge bg-success-subtle text-success" style="font-size: 9.5px;">14 Putaran (Nr = 14)</span>
                                                    </div>
                                                    <div class="row g-2 text-center">
                                                        <div class="col-6">
                                                            <small class="text-muted fw-bold d-block mb-1" style="font-size: 10px;">Plaintext Awal</small>
                                                            <table class="table table-bordered text-center mb-0 font-monospace" style="font-size: 10.5px; background: #f8fafc;">
                                                                <tbody>
                                                                    @foreach ($results['aes256']['plain_matrix'] as $row)
                                                                        <tr>
                                                                            @foreach ($row as $byteHex)
                                                                                <td class="p-1 text-dark" style="background: #f1f5f9; width: 25%;">{{ $byteHex }}</td>
                                                                            @endforeach
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-success fw-bold d-block mb-1" style="font-size: 10px;">Ciphertext Terenkripsi</small>
                                                            <table class="table table-bordered text-center mb-0 font-monospace" style="font-size: 10.5px; background: #f0fdf4;">
                                                                <tbody>
                                                                    @foreach ($results['aes256']['cipher_matrix'] as $row)
                                                                        <tr>
                                                                            @foreach ($row as $byteHex)
                                                                                <td class="p-1 fw-bold text-success" style="background: #dcfce7; width: 25%;">{{ $byteHex }}</td>
                                                                            @endforeach
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                    <small class="text-muted d-block text-center mt-2" style="font-size: 9.5px;">
                                                        <i class="fas fa-shield-halved text-success me-1"></i> Transformasi: <code>AddRoundKey &rarr; (SubBytes &rarr; ShiftRows &rarr; MixColumns &rarr; AddRoundKey)&times;13 &rarr; Final Round</code>
                                                    </small>
                                                </div>
                                                <div class="tab-pane fade" id="pills-dec-256" role="tabpanel">
                                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                                        <span class="text-xs fw-bold text-uppercase text-success">Proses Dekripsi: Ciphertext &rarr; Plaintext</span>
                                                        <span class="badge bg-success-subtle text-success" style="font-size: 9.5px;">14 Putaran Balik (Inv)</span>
                                                    </div>
                                                    <div class="row g-2 text-center">
                                                        <div class="col-6">
                                                            <small class="text-secondary fw-bold d-block mb-1" style="font-size: 10px;">Ciphertext Masukan</small>
                                                            <table class="table table-bordered text-center mb-0 font-monospace" style="font-size: 10.5px; background: #f8fafc;">
                                                                <tbody>
                                                                    @foreach ($results['aes256']['cipher_matrix'] as $row)
                                                                        <tr>
                                                                            @foreach ($row as $byteHex)
                                                                                <td class="p-1 text-secondary" style="background: #f1f5f9; width: 25%;">{{ $byteHex }}</td>
                                                                            @endforeach
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-success fw-bold d-block mb-1" style="font-size: 10px;">Plaintext Pulih (100%)</small>
                                                            <table class="table table-bordered text-center mb-0 font-monospace" style="font-size: 10.5px; background: #f0fdf4;">
                                                                <tbody>
                                                                    @foreach ($results['aes256']['plain_matrix'] as $row)
                                                                        <tr>
                                                                            @foreach ($row as $byteHex)
                                                                                <td class="p-1 fw-bold text-success" style="background: #dcfce7; width: 25%;">{{ $byteHex }}</td>
                                                                            @endforeach
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                    <small class="text-muted d-block text-center mt-2" style="font-size: 9.5px;">
                                                        <i class="fas fa-check-double text-success me-1"></i> Transformasi Balik: <code>InvShiftRows &rarr; InvSubBytes &rarr; AddRoundKey &rarr; InvMixColumns</code> (Byte identik terpulihkan sempurna)
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Visualisasi Proses Enkripsi, Dekripsi & Key Schedule Step-by-Step (Data Riil Blok 1) -->
                @php
                    $traceAlgorithms = [];
                    if (isset($results['aes128']['trace'])) $traceAlgorithms['aes128'] = $results['aes128'];
                    if (isset($results['aes256']['trace'])) $traceAlgorithms['aes256'] = $results['aes256'];
                @endphp
                @if (!empty($traceAlgorithms))
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 bg-white">
                        <div class="card-header bg-white border-bottom p-4">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-3 p-2.5 bg-warning bg-opacity-10 text-warning" style="background: #fffbeb;">
                                        <i class="fas fa-microchip fs-5 text-warning"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-0 text-dark">Visualisasi Step-by-Step Enkripsi, Dekripsi & Key Schedule (Data Riil Blok 1)</h5>
                                        <small class="text-muted">
                                            Berkas Uji: <strong>{{ $fileMetadata['nama_file'] }}</strong> &mdash;
                                            Standar <strong>NIST FIPS 197 (Column-Major 4&times;4)</strong>. Dekripsi sudah diproses otomatis; klik tombol unduh jika ingin menyimpan file.
                                        </small>
                                    </div>
                                </div>

                                @if (count($traceAlgorithms) > 1)
                                    <ul class="nav nav-pills gap-2 p-1 rounded-pill" style="background: #f1f5f9;" id="algoSwitchTabs" role="tablist">
                                        @foreach ($traceAlgorithms as $algoKey => $algoRes)
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link rounded-pill fw-bold px-3 py-1 {{ $loop->first ? 'active' : '' }}"
                                                        id="algo-tab-{{ $algoKey }}"
                                                        data-bs-toggle="pill"
                                                        data-bs-target="#algo-pane-{{ $algoKey }}"
                                                        type="button" role="tab">
                                                    <i class="fas {{ $algoKey === 'aes128' ? 'fa-lock' : 'fa-shield-halved' }} me-1"></i>
                                                    {{ $algoRes['nama_algoritma'] }} ({{ $algoRes['trace']['rounds'] }} Putaran)
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>

                        <div class="card-body p-4">
                            <div class="tab-content" id="algoSwitchTabsContent">
                                @foreach ($traceAlgorithms as $algoKey => $algoRes)
                                    @php $tr = $algoRes['trace']; @endphp
                                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="algo-pane-{{ $algoKey }}" role="tabpanel">
                                        <!-- Bar Aksi Unduh File Enkripsi (.rda) & Dekripsi (Original) -->
                                        <div class="p-3 rounded-4 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                            <div class="d-flex flex-wrap align-items-center gap-3 small">
                                                <span class="badge {{ $algoKey === 'aes128' ? 'bg-primary' : 'bg-success' }} px-3 py-2 fs-6">{{ $tr['algo'] }} ({{ $tr['rounds'] }} Rounds)</span>
                                                <span><strong>Ukuran .RDA:</strong> {{ $algoRes['ukuran_rda'] ?? '-' }}</span>
                                                <span><strong>Ukuran Original:</strong> {{ $algoRes['ukuran_original'] ?? '-' }}</span>
                                                <span><strong>Enkripsi:</strong> <span class="text-primary fw-bold">{{ $algoRes['waktu_enkripsi'] }} dtk</span></span>
                                                <span><strong>Dekripsi:</strong> <span class="text-success fw-bold">{{ $algoRes['waktu_dekripsi'] }} dtk</span></span>
                                            </div>
                                            <div class="d-flex flex-wrap gap-2">
                                                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 fw-semibold" onclick="downloadCipherFile('{{ $algoKey }}')">
                                                    <i class="fas fa-file-code text-warning me-1"></i> Unduh File Enkripsi (.rda)
                                                </button>
                                                <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold shadow-sm" onclick="downloadPlainFile('{{ $algoKey }}')">
                                                    <i class="fas fa-download me-1"></i> Unduh File Dekripsi (Original)
                                                </button>
                                            </div>
                                        </div>

                                        <!-- 3 Matriks Ringkasan: Plaintext, Kunci Awal, Ciphertext -->
                                        <div class="row g-3 mb-4">
                                            <div class="col-lg-4">
                                                <div class="p-3 rounded-4 h-100" style="background: #ecfdf5; border: 1px solid #86efac;">
                                                    <small class="text-success fw-bold text-uppercase d-block mb-2" style="font-size: 11px;">
                                                        <i class="fas fa-file-lines me-1"></i> Plaintext Asli Blok 1 (16 Bytes)
                                                    </small>
                                                    <div class="aes-grid-4x4 p-2 rounded-3 bg-white border mb-2">
                                                        @foreach ($tr['plain_matrix'] as $row)
                                                            @foreach ($row as $byteVal)
                                                                <div class="bg-success-subtle text-success">{{ $byteVal }}</div>
                                                            @endforeach
                                                        @endforeach
                                                    </div>
                                                    <small class="text-muted d-block" style="font-size: 11px;">Hex: <code class="text-success">{{ $tr['plain_raw_hex'] }}</code></small>
                                                    <small class="text-muted d-block mt-1" style="font-size: 11px;">ASCII: <code>{{ $tr['plain_text_ascii'] }}</code></small>
                                                </div>
                                            </div>

                                            <div class="col-lg-4">
                                                <div class="p-3 rounded-4 h-100" style="background: #eef2ff; border: 1px solid #c7d2fe;">
                                                    <small class="text-primary fw-bold text-uppercase d-block mb-2" style="font-size: 11px;">
                                                        <i class="fas fa-key me-1"></i> Kunci Awal / Round Key 0 ({{ $tr['algo'] }})
                                                    </small>
                                                    <div class="aes-grid-4x4 p-2 rounded-3 bg-white border mb-2">
                                                        @foreach ($tr['key_matrix'] as $row)
                                                            @foreach ($row as $byteVal)
                                                                <div class="bg-primary-subtle text-primary">{{ $byteVal }}</div>
                                                            @endforeach
                                                        @endforeach
                                                    </div>
                                                    <small class="text-muted d-block" style="font-size: 11px;">Password: <code class="text-dark fw-bold">{{ $tr['raw_password'] }}</code></small>
                                                    <small class="text-muted d-block mt-1 text-break" style="font-size: 11px;">{{ $tr['hash_name'] }}: <code class="text-primary">{{ $tr['digest_hash'] }}</code></small>
                                                </div>
                                            </div>

                                            <div class="col-lg-4">
                                                <div class="p-3 rounded-4 h-100" style="background: #fef2f2; border: 1px solid #fecaca;">
                                                    <small class="text-danger fw-bold text-uppercase d-block mb-2" style="font-size: 11px;">
                                                        <i class="fas fa-lock me-1"></i> Ciphertext (.RDA) Blok 1 (16 Bytes)
                                                    </small>
                                                    <div class="aes-grid-4x4 p-2 rounded-3 bg-white border mb-2">
                                                        @foreach ($tr['cipher_matrix'] as $row)
                                                            @foreach ($row as $byteVal)
                                                                <div class="bg-danger-subtle text-danger">{{ $byteVal }}</div>
                                                            @endforeach
                                                        @endforeach
                                                    </div>
                                                    <small class="text-muted d-block" style="font-size: 11px;">Hex: <code class="text-danger">{{ $tr['cipher_raw_hex'] }}</code></small>
                                                    <small class="text-muted d-block mt-1" style="font-size: 11px;">Pemetaan: <strong>Column-Major 4&times;4 (NIST FIPS 197)</strong></small>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- 3 Tab Inner: Enkripsi, Dekripsi, Key Schedule -->
                                        <ul class="nav nav-pills nav-fill gap-2 p-2 rounded-4 mb-4" style="background: #f1f5f9;" role="tablist">
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link active fw-bold rounded-3" data-bs-toggle="pill" data-bs-target="#enc-tab-{{ $algoKey }}" type="button" role="tab">
                                                    <i class="fas fa-lock me-1"></i> Step-by-Step Enkripsi (Round 0 &ndash; {{ $tr['rounds'] }})
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link fw-bold rounded-3" data-bs-toggle="pill" data-bs-target="#dec-tab-{{ $algoKey }}" type="button" role="tab">
                                                    <i class="fas fa-lock-open me-1"></i> Step-by-Step Dekripsi (Step 0 &ndash; {{ $tr['rounds'] }})
                                                </button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link fw-bold rounded-3" data-bs-toggle="pill" data-bs-target="#key-tab-{{ $algoKey }}" type="button" role="tab">
                                                    <i class="fas fa-key me-1"></i> Key Schedule Lengkap (K0 &ndash; K{{ $tr['rounds'] }})
                                                </button>
                                            </li>
                                        </ul>

                                        <div class="tab-content">
                                            <!-- Inner Tab 1: Enkripsi -->
                                            <div class="tab-pane fade show active" id="enc-tab-{{ $algoKey }}" role="tabpanel">
                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                                    <small class="text-muted">Transformasi <strong>Plaintext &rarr; Ciphertext</strong> ({{ $tr['algo'] }}, {{ $tr['rounds'] }} putaran).</small>
                                                    <div class="d-flex gap-2">
                                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-3" onclick="toggleAccordionAll('accEnc_{{ $algoKey }}', true)">
                                                            <i class="fas fa-angles-down me-1"></i> Buka Semua Putaran
                                                        </button>
                                                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-3" onclick="toggleAccordionAll('accEnc_{{ $algoKey }}', false)">
                                                            <i class="fas fa-angles-up me-1"></i> Tutup Semua
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="accordion" id="accEnc_{{ $algoKey }}">
                                                    @foreach ($tr['encrypt_rounds'] as $rd)
                                                        @php $isOpen = in_array($rd['round'], [0, 1, $tr['rounds']]); @endphp
                                                        <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                                                            <h2 class="accordion-header">
                                                                <button class="accordion-button {{ $isOpen ? '' : 'collapsed' }} py-3 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#encCol_{{ $algoKey }}_{{ $rd['round'] }}">
                                                                    <span class="badge {{ $rd['type'] === 'final' ? 'bg-danger' : ($rd['type'] === 'initial' ? 'bg-dark' : 'bg-primary') }} me-2">Round {{ $rd['round'] }}</span>
                                                                    <span class="text-dark me-auto">{{ $rd['title'] }}</span>
                                                                    <small class="font-monospace text-muted d-none d-md-inline me-3">{{ $rd['output_hex'] }}</small>
                                                                </button>
                                                            </h2>
                                                            <div id="encCol_{{ $algoKey }}_{{ $rd['round'] }}" class="accordion-collapse collapse {{ $isOpen ? 'show' : '' }}">
                                                                <div class="accordion-body bg-white p-3">
                                                                    @if ($rd['type'] === 'initial')
                                                                        <div class="row g-3">
                                                                            <div class="col-md-4"><div class="step-card-box"><small class="fw-bold text-success d-block mb-2">Input: Plaintext State</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($tr['plain_matrix'] as $r) @foreach ($r as $v) <div class="bg-success-subtle text-success">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-md-4"><div class="step-card-box"><small class="fw-bold text-primary d-block mb-2">&oplus; Round Key 0 (K0)</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-md-4"><div class="step-card-box" style="background: #eef2ff; border-color: #c7d2fe;"><small class="fw-bold text-dark d-block mb-2">= Hasil Round 0</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-dark text-white">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                        </div>
                                                                    @elseif ($rd['type'] === 'main')
                                                                        <div class="row g-3">
                                                                            <div class="col-lg col-md-6"><div class="step-card-box"><small class="fw-bold text-success d-block mb-2">1. SubBytes</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['subbytes'] as $r) @foreach ($r as $v) <div class="bg-success-subtle text-success">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-lg col-md-6"><div class="step-card-box"><small class="fw-bold text-info d-block mb-2">2. ShiftRows</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['shiftrows'] as $r) @foreach ($r as $v) <div class="bg-info-subtle text-info-emphasis">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-lg col-md-6"><div class="step-card-box"><small class="fw-bold text-warning-emphasis d-block mb-2">3. MixColumns</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['mixcolumns'] as $r) @foreach ($r as $v) <div class="bg-warning-subtle text-warning-emphasis">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-lg col-md-6"><div class="step-card-box"><small class="fw-bold text-primary d-block mb-2">&oplus; Key K{{ $rd['round'] }}</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-lg col-md-12"><div class="step-card-box" style="background: #eef2ff; border-color: #c7d2fe;"><small class="fw-bold text-dark d-block mb-2">4. Output Round {{ $rd['round'] }}</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-dark text-white">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                        </div>
                                                                    @else
                                                                        <div class="row g-3">
                                                                            <div class="col-md-3"><div class="step-card-box"><small class="fw-bold text-success d-block mb-2">1. SubBytes</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['subbytes'] as $r) @foreach ($r as $v) <div class="bg-success-subtle text-success">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-md-3"><div class="step-card-box"><small class="fw-bold text-info d-block mb-2">2. ShiftRows</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['shiftrows'] as $r) @foreach ($r as $v) <div class="bg-info-subtle text-info-emphasis">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-md-3"><div class="step-card-box"><small class="fw-bold text-primary d-block mb-2">&oplus; Key K{{ $rd['round'] }}</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-md-3"><div class="step-card-box" style="background: #fef2f2; border-color: #fca5a5;"><small class="fw-bold text-danger d-block mb-2">3. Ciphertext (.RDA)</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-danger text-white">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                        </div>
                                                                        @if ($tr['encrypt_verified'])
                                                                            <div class="alert alert-success py-2 px-3 mt-3 mb-0 small"><i class="fas fa-check-circle me-1"></i><strong>Terverifikasi 100% Cocok!</strong> Output Ciphertext: <code>{{ $rd['output_hex'] }}</code></div>
                                                                        @endif
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <!-- Inner Tab 2: Dekripsi -->
                                            <div class="tab-pane fade" id="dec-tab-{{ $algoKey }}" role="tabpanel">
                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                                    <small class="text-muted">Pembalikan <strong>Ciphertext (.RDA) &rarr; Plaintext Original</strong> dari K{{ $tr['rounds'] }} mundur ke K0.</small>
                                                    <div class="d-flex gap-2">
                                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-3" onclick="toggleAccordionAll('accDec_{{ $algoKey }}', true)">
                                                            <i class="fas fa-angles-down me-1"></i> Buka Semua Putaran
                                                        </button>
                                                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-3" onclick="toggleAccordionAll('accDec_{{ $algoKey }}', false)">
                                                            <i class="fas fa-angles-up me-1"></i> Tutup Semua
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="accordion" id="accDec_{{ $algoKey }}">
                                                    @foreach ($tr['decrypt_rounds'] as $rd)
                                                        @php $isOpen = in_array($rd['round'], [0, 1, $tr['rounds']]); @endphp
                                                        <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                                                            <h2 class="accordion-header">
                                                                <button class="accordion-button {{ $isOpen ? '' : 'collapsed' }} py-3 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#decCol_{{ $algoKey }}_{{ $rd['round'] }}">
                                                                    <span class="badge {{ $rd['type'] === 'final' ? 'bg-success' : ($rd['type'] === 'initial' ? 'bg-dark' : 'bg-info text-dark') }} me-2">Step {{ $rd['round'] }}</span>
                                                                    <span class="text-dark me-auto">{{ $rd['title'] }}</span>
                                                                    <small class="font-monospace text-muted d-none d-md-inline me-3">{{ $rd['output_hex'] }}</small>
                                                                </button>
                                                            </h2>
                                                            <div id="decCol_{{ $algoKey }}_{{ $rd['round'] }}" class="accordion-collapse collapse {{ $isOpen ? 'show' : '' }}">
                                                                <div class="accordion-body bg-white p-3">
                                                                    @if ($rd['type'] === 'initial')
                                                                        <div class="row g-3">
                                                                            <div class="col-md-4"><div class="step-card-box"><small class="fw-bold text-danger d-block mb-2">Input: Ciphertext (.RDA)</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($tr['cipher_matrix'] as $r) @foreach ($r as $v) <div class="bg-danger-subtle text-danger">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-md-4"><div class="step-card-box"><small class="fw-bold text-primary d-block mb-2">&oplus; Key K{{ $rd['round_key_index'] }}</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-md-4"><div class="step-card-box" style="background: #eef2ff; border-color: #c7d2fe;"><small class="fw-bold text-dark d-block mb-2">= Hasil Initial</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-dark text-white">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                        </div>
                                                                    @elseif ($rd['type'] === 'main')
                                                                        <div class="row g-3">
                                                                            <div class="col-lg col-md-6"><div class="step-card-box"><small class="fw-bold text-info d-block mb-2">1. InvShiftRows</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['inv_shiftrows'] as $r) @foreach ($r as $v) <div class="bg-info-subtle text-info-emphasis">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-lg col-md-6"><div class="step-card-box"><small class="fw-bold text-success d-block mb-2">2. InvSubBytes</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['inv_subbytes'] as $r) @foreach ($r as $v) <div class="bg-success-subtle text-success">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-lg col-md-6"><div class="step-card-box"><small class="fw-bold text-primary d-block mb-2">&oplus; Key K{{ $rd['round_key_index'] }}</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-lg col-md-6"><div class="step-card-box"><small class="fw-bold text-secondary d-block mb-2">3. AddRoundKey</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-secondary-subtle text-dark">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-lg col-md-12"><div class="step-card-box" style="background: #eef2ff; border-color: #c7d2fe;"><small class="fw-bold text-dark d-block mb-2">4. InvMixColumns</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['inv_mixcolumns'] as $r) @foreach ($r as $v) <div class="bg-dark text-white">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                        </div>
                                                                    @else
                                                                        <div class="row g-3">
                                                                            <div class="col-md-3"><div class="step-card-box"><small class="fw-bold text-info d-block mb-2">1. InvShiftRows</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['inv_shiftrows'] as $r) @foreach ($r as $v) <div class="bg-info-subtle text-info-emphasis">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-md-3"><div class="step-card-box"><small class="fw-bold text-success d-block mb-2">2. InvSubBytes</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['inv_subbytes'] as $r) @foreach ($r as $v) <div class="bg-success-subtle text-success">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-md-3"><div class="step-card-box"><small class="fw-bold text-primary d-block mb-2">&oplus; Key K0</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['round_key']['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                            <div class="col-md-3"><div class="step-card-box" style="background: #ecfdf5; border-color: #86efac;"><small class="fw-bold text-success d-block mb-2">3. Plaintext Asli</small><div class="aes-grid-4x4 bg-white p-2 rounded border">@foreach ($rd['after_add_round_key'] as $r) @foreach ($r as $v) <div class="bg-success text-white">{{ $v }}</div> @endforeach @endforeach</div></div></div>
                                                                        </div>
                                                                        @if ($tr['decrypt_verified'])
                                                                            <div class="alert alert-success py-2 px-3 mt-3 mb-0 small"><i class="fas fa-check-circle me-1"></i><strong>Terverifikasi 100% Pulih!</strong> Plaintext: <code>{{ $rd['output_hex'] }}</code> | ASCII: <code>{{ $tr['plain_text_ascii'] }}</code></div>
                                                                        @endif
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <!-- Inner Tab 3: Key Schedule -->
                                            <div class="tab-pane fade" id="key-tab-{{ $algoKey }}" role="tabpanel">
                                                <p class="small text-muted mb-3">Seluruh <strong>{{ count($tr['round_keys']) }} Subkunci Putaran (K0 &ndash; K{{ $tr['rounds'] }})</strong> hasil Key Expansion {{ $tr['algo'] }} dari password <code>{{ $tr['raw_password'] }}</code>.</p>
                                                <div class="row g-3">
                                                    @foreach ($tr['round_keys'] as $rk)
                                                        <div class="col-xl-3 col-lg-4 col-md-6">
                                                            <div class="step-card-box">
                                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                                    <span class="badge bg-primary">Round Key {{ $rk['round'] }} (K{{ $rk['round'] }})</span>
                                                                    <small class="text-muted">16 Bytes</small>
                                                                </div>
                                                                <div class="aes-grid-4x4 bg-white p-2 rounded border mb-2">
                                                                    @foreach ($rk['matrix'] as $r) @foreach ($r as $v) <div class="bg-primary-subtle text-primary">{{ $v }}</div> @endforeach @endforeach
                                                                </div>
                                                                <small class="font-monospace text-muted d-block text-break" style="font-size: 10.5px;">{{ $rk['hex'] }}</small>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
                @if (isset($results['aes128']) && isset($results['aes256']))
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-4">
                            <h5 class="fw-bold text-dark mb-1"><i class="fas fa-chart-column text-indigo me-2" style="color: #4f46e5;"></i>Visualisasi Grafik Komparasi Komputasi</h5>
                            <p class="text-muted mb-3" style="font-size: 13px;">Visualisasi grafis perbandingan durasi komputasi dan throughput antara AES-128 dan AES-256</p>
                            
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="p-3 rounded-4 bg-light border h-100">
                                        <h6 class="fw-bold text-dark mb-2 text-center">Perbandingan Waktu Komputasi (Detik)</h6>
                                        <div id="chartWaktu" style="min-height: 280px;"></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 rounded-4 bg-light border h-100">
                                        <h6 class="fw-bold text-dark mb-2 text-center">Kecepatan Throughput (MB / Detik)</h6>
                                        <div id="chartThroughput" style="min-height: 280px;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-4">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-scale-balanced text-primary me-2"></i>Matriks Komparasi Kinerja Kriptografi</h5>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Parameter Evaluasi</th>
                                            <th class="text-primary"><i class="fas fa-lock me-1"></i> AES-128 bit</th>
                                            <th class="text-success"><i class="fas fa-shield-halved me-1"></i> AES-256 bit</th>
                                            <th>Keterangan / Analisis</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $enc128 = floatval($results['aes128']['waktu_enkripsi']);
                                            $enc256 = floatval($results['aes256']['waktu_enkripsi']);
                                            $dec128 = floatval($results['aes128']['waktu_dekripsi']);
                                            $dec256 = floatval($results['aes256']['waktu_dekripsi']);
                                            $tot128 = floatval($results['aes128']['total_waktu']);
                                            $tot256 = floatval($results['aes256']['total_waktu']);

                                            $diffEnc = $enc256 - $enc128;
                                            $pctEnc = $enc128 > 0 ? ($diffEnc / $enc128) * 100 : 0;

                                            $diffDec = $dec256 - $dec128;
                                            $pctDec = $dec128 > 0 ? ($diffDec / $dec128) * 100 : 0;

                                            $diffTot = $tot256 - $tot128;
                                            $pctTot = $tot128 > 0 ? ($diffTot / $tot128) * 100 : 0;

                                            $tp128Kb = floatval(str_replace(',', '', $results['aes128']['throughput_enc_kb'] ?? 0));
                                            $tp256Kb = floatval(str_replace(',', '', $results['aes256']['throughput_enc_kb'] ?? 0));
                                        @endphp
                                        <tr>
                                            <td class="fw-semibold">Panjang Kunci (Key Size)</td>
                                            <td>128 bit (16 bytes)</td>
                                            <td>256 bit (32 bytes)</td>
                                            <td class="text-muted">AES-256 memiliki ruang kunci <strong>2<sup>256</sup></strong> (jauh lebih kuat terhadap serangan <em>brute-force</em> &amp; komputasi kuantum).</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold">Jumlah Putaran Transformasi (<em>N<sub>r</sub></em>)</td>
                                            <td>10 Rounds</td>
                                            <td>14 Rounds</td>
                                            <td class="text-muted">AES-256 mengeksekusi <strong>+4 putaran tambahan (+40%)</strong> untuk tingkat difusi &amp; keamanan lebih tinggi.</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold">Waktu Enkripsi Berkas</td>
                                            <td class="fw-bold text-primary">{{ $results['aes128']['waktu_enkripsi'] }} dtk</td>
                                            <td class="fw-bold text-success">{{ $results['aes256']['waktu_enkripsi'] }} dtk</td>
                                            <td>
                                                @if ($diffEnc >= 0)
                                                    <span class="badge bg-primary-subtle text-primary border px-2 py-1">
                                                        AES-128 lebih cepat {{ number_format(abs($diffEnc), 4) }} dtk (+{{ number_format(abs($pctEnc), 1) }}% waktu pada AES-256)
                                                    </span>
                                                @else
                                                    <span class="badge bg-success-subtle text-success border px-2 py-1">
                                                        AES-256 lebih cepat {{ number_format(abs($diffEnc), 4) }} dtk ({{ number_format(abs($pctEnc), 1) }}%, faktor fluktuasi CPU)
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold">Waktu Dekripsi Berkas</td>
                                            <td class="fw-bold text-primary">{{ $results['aes128']['waktu_dekripsi'] }} dtk</td>
                                            <td class="fw-bold text-success">{{ $results['aes256']['waktu_dekripsi'] }} dtk</td>
                                            <td>
                                                @if ($diffDec >= 0)
                                                    <span class="badge bg-primary-subtle text-primary border px-2 py-1">
                                                        AES-128 lebih cepat {{ number_format(abs($diffDec), 4) }} dtk (+{{ number_format(abs($pctDec), 1) }}% waktu pada AES-256)
                                                    </span>
                                                @else
                                                    <span class="badge bg-success-subtle text-success border px-2 py-1">
                                                        AES-256 lebih cepat {{ number_format(abs($diffDec), 4) }} dtk ({{ number_format(abs($pctDec), 1) }}%, faktor fluktuasi CPU)
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold">Total Durasi (Enkripsi + Dekripsi)</td>
                                            <td class="fw-bold text-primary">{{ $results['aes128']['total_waktu'] }} dtk</td>
                                            <td class="fw-bold text-success">{{ $results['aes256']['total_waktu'] }} dtk</td>
                                            <td class="text-muted">
                                                @if ($diffTot >= 0)
                                                    AES-128 unggul <strong>{{ number_format(abs($diffTot), 4) }} dtk</strong> (AES-256 butuh ~<strong>{{ number_format(abs($pctTot), 1) }}%</strong> waktu lebih lama sesuai tambahan 4 putaran).
                                                @else
                                                    Selisih total <strong>{{ number_format(abs($diffTot), 4) }} dtk</strong> ({{ number_format(abs($pctTot), 1) }}%).
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold">Kecepatan (<em>Throughput</em> Enkripsi)</td>
                                            <td>
                                                <strong>{{ $results['aes128']['throughput_enc_kb'] ?? '-' }} KB/s</strong>
                                                <small class="text-muted d-block">({{ $results['aes128']['throughput_enc'] }} MB/s)</small>
                                            </td>
                                            <td>
                                                <strong>{{ $results['aes256']['throughput_enc_kb'] ?? '-' }} KB/s</strong>
                                                <small class="text-muted d-block">({{ $results['aes256']['throughput_enc'] }} MB/s)</small>
                                            </td>
                                            <td class="text-muted">
                                                @if ($tp128Kb > $tp256Kb)
                                                    <em>Throughput</em> AES-128 lebih tinggi <strong>{{ number_format($tp128Kb - $tp256Kb, 2) }} KB/s</strong> karena hanya mengeksekusi 10 putaran.
                                                @elseif ($tp256Kb > $tp128Kb)
                                                    <em>Throughput</em> hampir setara (selisih {{ number_format($tp256Kb - $tp128Kb, 2) }} KB/s akibat variasi beban CPU).
                                                @else
                                                    <em>Throughput</em> kedua algoritma seimbang pada pengujian ini.
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold">Integritas Berkas Dekripsi</td>
                                            <td><span class="badge bg-success-subtle text-success">{{ $results['aes128']['integritas'] }}</span></td>
                                            <td><span class="badge bg-success-subtle text-success">{{ $results['aes256']['integritas'] }}</span></td>
                                            <td class="text-muted">Seluruh byte file berhasil direkonstruksi 100% tanpa distorsi data (standar NIST FIPS 197).</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            @endif
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-3 p-2 d-flex align-items-center justify-content-center" style="background: #f0fdf4; color: #16a34a; width: 40px; height: 40px;">
                                <i class="fas fa-database fs-5"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark mb-0">Riwayat Hasil Pengujian Kriptografi</h5>
                                <small class="text-muted">Data tersimpan di tabel database tersendiri: <code>pengujian_kriptografi</code></small>
                            </div>
                        </div>
                        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold">
                            Total: {{ count($riwayatPengujian ?? []) }} Pengujian
                        </span>
                    </div>

                    @if (isset($riwayatPengujian) && count($riwayatPengujian) > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 50px;">#</th>
                                        <th>Nama Berkas Uji</th>
                                        <th>Ukuran & Blok</th>
                                        <th>Mode Uji</th>
                                        <th>Hasil AES-128 (Enc / Dec)</th>
                                        <th>Hasil AES-256 (Enc / Dec)</th>
                                        <th>Waktu Uji</th>
                                        <th class="text-center" style="width: 80px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($riwayatPengujian as $idx => $item)
                                        <tr>
                                            <td class="text-center fw-bold text-muted">{{ $idx + 1 }}</td>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $item->nama_file }}</div>
                                                <small class="text-muted font-monospace">Kunci: {{ $item->password_sample }}</small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-primary">{{ $item->ukuran_formatted }}</div>
                                                <small class="text-muted">{{ number_format($item->total_blok) }} Blok 16-B</small>
                                            </td>
                                            <td>
                                                @if ($item->mode_pengujian === 'both')
                                                    <span class="badge bg-indigo text-white px-2 py-1 rounded-pill" style="background: #4f46e5;">Komparasi</span>
                                                @elseif ($item->mode_pengujian === 'aes128')
                                                    <span class="badge bg-primary px-2 py-1 rounded-pill">AES-128</span>
                                                @else
                                                    <span class="badge bg-success px-2 py-1 rounded-pill">AES-256</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($item->aes128_waktu_enc !== null)
                                                    <div class="d-flex align-items-center gap-1 mb-1">
                                                        <span class="badge bg-light text-dark border" style="font-size: 11px;">
                                                            <i class="fas fa-lock text-primary me-1"></i>{{ $item->aes128_waktu_enc }}s ({{ $item->aes128_throughput_enc }} MB/s)
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <span class="badge bg-light text-success border" style="font-size: 11px;">
                                                            <i class="fas fa-unlock-keyhole text-success me-1"></i>{{ $item->aes128_waktu_dec }}s ({{ $item->aes128_throughput_dec }} MB/s)
                                                        </span>
                                                    </div>
                                                @else
                                                    <span class="text-muted small">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($item->aes256_waktu_enc !== null)
                                                    <div class="d-flex align-items-center gap-1 mb-1">
                                                        <span class="badge bg-light text-dark border" style="font-size: 11px;">
                                                            <i class="fas fa-lock text-success me-1"></i>{{ $item->aes256_waktu_enc }}s ({{ $item->aes256_throughput_enc }} MB/s)
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <span class="badge bg-light text-success border" style="font-size: 11px;">
                                                            <i class="fas fa-unlock-keyhole text-success me-1"></i>{{ $item->aes256_waktu_dec }}s ({{ $item->aes256_throughput_dec }} MB/s)
                                                        </span>
                                                    </div>
                                                @else
                                                    <span class="text-muted small">-</span>
                                                @endif
                                            </td>
                                            <td class="text-muted" style="font-size: 12px;">
                                                <i class="far fa-clock me-1"></i>
                                                {{ \Carbon\Carbon::parse($item->created_at)->locale('id')->isoFormat('D MMM Y, HH:mm') }}
                                            </td>
                                            <td class="text-center">
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-action-gray dropdown-toggle" 
                                                            type="button" 
                                                            data-bs-toggle="dropdown" 
                                                            aria-expanded="false">
                                                        <i class="fas fa-ellipsis-vertical me-1 text-muted"></i> Aksi
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 p-2" style="font-size: 12px; min-width: 230px;">
                                                        <li><h6 class="dropdown-header text-uppercase text-muted py-1" style="font-size: 10px; letter-spacing: 0.5px;">Unduh Berkas Terenkripsi</h6></li>
                                                        @if ($item->aes128_waktu_enc !== null)
                                                            <li>
                                                                <a class="dropdown-item py-1.5 rounded-2 text-primary" href="{{ route('adm.download_pengujian_file', ['id' => $item->id, 'type' => 'cipher', 'algo' => 'cipher128']) }}">
                                                                    <i class="fas fa-file-shield me-2 text-primary"></i> Ciphertext AES-128 (.rda)
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if ($item->aes256_waktu_enc !== null)
                                                            <li>
                                                                <a class="dropdown-item py-1.5 rounded-2 text-success" href="{{ route('adm.download_pengujian_file', ['id' => $item->id, 'type' => 'cipher', 'algo' => 'cipher256']) }}">
                                                                    <i class="fas fa-file-shield me-2 text-success"></i> Ciphertext AES-256 (.rda)
                                                                </a>
                                                            </li>
                                                        @endif

                                                        <li><hr class="dropdown-divider my-1"></li>
                                                        <li><h6 class="dropdown-header text-uppercase text-muted py-1" style="font-size: 10px; letter-spacing: 0.5px;">Unduh Berkas Terdekripsi</h6></li>
                                                        @if ($item->aes128_waktu_enc !== null)
                                                            <li>
                                                                <a class="dropdown-item py-1.5 rounded-2 text-dark" href="{{ route('adm.download_pengujian_file', ['id' => $item->id, 'type' => 'plain', 'algo' => 'cipher128']) }}">
                                                                    <i class="fas fa-file-circle-check me-2 text-primary"></i> Dekripsi AES-128
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if ($item->aes256_waktu_enc !== null)
                                                            <li>
                                                                <a class="dropdown-item py-1.5 rounded-2 text-dark" href="{{ route('adm.download_pengujian_file', ['id' => $item->id, 'type' => 'plain', 'algo' => 'cipher256']) }}">
                                                                    <i class="fas fa-file-circle-check me-2 text-success"></i> Dekripsi AES-256
                                                                </a>
                                                            </li>
                                                        @endif

                                                        <li><hr class="dropdown-divider my-1"></li>
                                                        <li>
                                                            <a class="dropdown-item py-1.5 rounded-2 text-danger" 
                                                               href="{{ route('adm.hapus_pengujian_kriptografi', $item->id) }}" 
                                                               onclick="return confirm('Hapus baris riwayat pengujian ini?')">
                                                                <i class="fas fa-trash-can me-2"></i> Hapus Riwayat
                                                            </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-box-open fs-2 mb-2 d-block text-secondary"></i>
                            <span>Belum ada data pengujian yang tersimpan di tabel database. Lakukan pengujian di formulir atas untuk menyimpan data secara otomatis.</span>
                        </div>
                    @endif
                </div>

            </div>

        </div>
    </div>
</div>

@if (isset($results['aes128']) && isset($results['aes256']))
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Chart Waktu
            var optionsWaktu = {
                series: [{
                    name: 'AES-128',
                    data: [{{ $results['aes128']['waktu_enkripsi'] }}, {{ $results['aes128']['waktu_dekripsi'] }}]
                }, {
                    name: 'AES-256',
                    data: [{{ $results['aes256']['waktu_enkripsi'] }}, {{ $results['aes256']['waktu_dekripsi'] }}]
                }],
                chart: {
                    type: 'bar',
                    height: 280,
                    toolbar: { show: false }
                },
                plotOptions: {
                    bar: {
                        horizontal: false,
                        columnWidth: '45%',
                        borderRadius: 6
                    },
                },
                colors: ['#3b82f6', '#10b981'],
                dataLabels: { enabled: true, formatter: function(val) { return val + "s"; } },
                xaxis: {
                    categories: ['Waktu Enkripsi', 'Waktu Dekripsi'],
                },
                yaxis: {
                    title: { text: 'Durasi (Detik)' }
                },
                tooltip: {
                    theme: 'dark',
                    y: { formatter: function(val) { return val + " detik"; } }
                }
            };
            var chartWaktu = new ApexCharts(document.querySelector("#chartWaktu"), optionsWaktu);
            chartWaktu.render();

            // Chart Throughput
            var optionsThroughput = {
                series: [{
                    name: 'Kecepatan Enkripsi',
                    data: [{{ $results['aes128']['throughput_enc'] }}, {{ $results['aes256']['throughput_enc'] }}]
                }],
                chart: {
                    type: 'bar',
                    height: 280,
                    toolbar: { show: false }
                },
                plotOptions: {
                    bar: {
                        horizontal: true,
                        barHeight: '40%',
                        borderRadius: 6,
                        distributed: true
                    }
                },
                colors: ['#3b82f6', '#10b981'],
                dataLabels: { enabled: true, formatter: function(val) { return val + " MB/s"; } },
                xaxis: {
                    categories: ['AES-128 (10R)', 'AES-256 (14R)'],
                    title: { text: 'Kecepatan (MB / Detik)' }
                },
                legend: { show: false },
                tooltip: {
                    theme: 'dark',
                    y: { formatter: function(val) { return val + " MB/detik"; } }
                }
            };
            var chartThroughput = new ApexCharts(document.querySelector("#chartThroughput"), optionsThroughput);
            chartThroughput.render();
        });
    </script>
@endif

<script>
document.addEventListener('DOMContentLoaded', function() {
    var benchmarkForm = document.getElementById('benchmarkForm');
    var testFileInput = document.getElementById('testFileInput');
    var passwordInput = document.getElementById('passwordInput');
    var modeSelect = document.getElementById('modePengujianSelect');
    var liveConsole = document.getElementById('liveConsoleLog');
    var procTimerText = document.getElementById('procTimerText');
    var procStatusText = document.getElementById('procStatusText');
    var procProgressBar = document.getElementById('procProgressBar');

    if (benchmarkForm) {
        benchmarkForm.addEventListener('submit', function(e) {
            if (!testFileInput.files || testFileInput.files.length === 0) {
                return;
            }

            var file = testFileInput.files[0];
            var fileName = file.name;
            var fileSize = file.size;
            var fileSizeKb = (fileSize / 1024).toFixed(2);
            var blocks = Math.ceil(fileSize / 16);
            var mode = modeSelect.value;
            var modeName = mode === 'both' ? 'AES-128 & AES-256' : (mode === 'aes128' ? 'AES-128 (10 Putaran)' : 'AES-256 (14 Putaran)');

            // Reset console log
            liveConsole.innerHTML = '';

            // Baca 16 byte pertama berkas riil menggunakan FileReader
            var block1El = document.getElementById('procBlock1Hex');
            if (block1El && file.slice) {
                var reader = new FileReader();
                reader.onload = function(ev) {
                    var bytes = new Uint8Array(ev.target.result);
                    var hexArr = [];
                    for (var i = 0; i < 16; i++) {
                        var b = i < bytes.length ? bytes[i] : 0;
                        hexArr.push(('0' + b.toString(16).toUpperCase()).slice(-2));
                    }
                    block1El.textContent = hexArr.join(' ');
                };
                reader.readAsArrayBuffer(file.slice(0, 16));
            }

            // Tampilkan Modal Bootstrap
            var modalEl = document.getElementById('modalProcessing');
            var bsModal = new bootstrap.Modal(modalEl, { backdrop: 'static', keyboard: false });
            bsModal.show();

            var startTime = performance.now();
            var timerInterval = setInterval(function() {
                var elapsed = ((performance.now() - startTime) / 1000).toFixed(2);
                procTimerText.textContent = elapsed + " dtk";
            }, 80);

            function logMessage(text, colorClass) {
                var d = new Date();
                var timeStr = d.toTimeString().split(' ')[0];
                var line = document.createElement('div');
                line.className = colorClass || 'text-light';
                line.innerHTML = '<span class="text-white-50">[' + timeStr + ']</span> ' + text;
                liveConsole.appendChild(line);
                var box = document.getElementById('liveConsoleBox');
                if (box) box.scrollTop = box.scrollHeight;
            }

            // Estimasi durasi realistis berdasarkan ukuran file & mode (pure PHP AES)
            var estSec = Math.max(3, (fileSize / 35000) * (mode === 'both' ? 2.4 : (mode === 'aes256' ? 1.4 : 1.0)));

            // Step 1: File Reading
            setTimeout(function() {
                document.getElementById('stepRead').style.background = 'rgba(56, 189, 248, 0.2)';
                document.getElementById('badgeStepRead').className = 'badge bg-info rounded-pill';
                document.getElementById('badgeStepRead').textContent = 'Membaca';
                procStatusText.textContent = 'Membaca berkas biner (' + fileSizeKb + ' KB, ' + blocks.toLocaleString() + ' blok 16-byte)...';
                procProgressBar.style.width = '18%';
                logMessage('Membaca berkas: <strong>' + fileName + '</strong> (' + fileSizeKb + ' KB)', 'text-info');
                logMessage('Memecah stream biner menjadi <strong>' + blocks.toLocaleString() + ' blok</strong> @ 16-byte (Column-Major 4x4).', 'text-light');
            }, 200);

            // Step 2: Key Expansion
            setTimeout(function() {
                document.getElementById('badgeStepRead').className = 'badge bg-success rounded-pill';
                document.getElementById('badgeStepRead').textContent = 'Selesai';
                document.getElementById('stepKey').style.background = 'rgba(234, 179, 8, 0.2)';
                document.getElementById('badgeStepKey').className = 'badge bg-warning text-dark rounded-pill';
                document.getElementById('badgeStepKey').textContent = 'Proses';
                procStatusText.textContent = 'Membangkitkan Key Schedule ' + modeName + '...';
                procProgressBar.style.width = '32%';
                logMessage('Derivasi kunci rahasia untuk mode <strong>' + modeName + '</strong>...', 'text-warning');
                if (mode === 'both' || mode === 'aes128') {
                    logMessage('[AES-128] MD5 Key -> 16-byte Secret Key -> 44 words (11 Round Keys K0..K10)', 'text-white-50');
                }
                if (mode === 'both' || mode === 'aes256') {
                    logMessage('[AES-256] SHA-256 Key -> 32-byte Secret Key -> 60 words (15 Round Keys K0..K14)', 'text-white-50');
                }
            }, 700);

            // Step 3: Encryption
            setTimeout(function() {
                document.getElementById('badgeStepKey').className = 'badge bg-success rounded-pill';
                document.getElementById('badgeStepKey').textContent = 'Selesai';
                document.getElementById('stepEnc').style.background = 'rgba(79, 70, 229, 0.25)';
                document.getElementById('badgeStepEnc').className = 'badge bg-primary rounded-pill';
                document.getElementById('badgeStepEnc').textContent = 'Berjalan';
                procStatusText.textContent = 'Menjalankan Enkripsi AES (SubBytes → ShiftRows → MixColumns → AddRoundKey)...';
                procProgressBar.style.width = '55%';
                logMessage('Mengeksekusi enkripsi <strong>' + blocks.toLocaleString() + ' blok</strong> pada server PHP Native...', 'text-primary');
                logMessage('Formula Round: S[r] = AddRoundKey(MixColumns(ShiftRows(SubBytes(S[r-1]))))', 'text-white-50');
            }, 1300);

            // Step 4: Decryption & Integrity Verification (dinamis mengikuti estimasi durasi)
            setTimeout(function() {
                document.getElementById('badgeStepEnc').className = 'badge bg-success rounded-pill';
                document.getElementById('badgeStepEnc').textContent = 'Selesai';
                document.getElementById('stepDec').style.background = 'rgba(16, 185, 129, 0.22)';
                document.getElementById('badgeStepDec').className = 'badge bg-success rounded-pill';
                document.getElementById('badgeStepDec').textContent = 'Memproses';
                procStatusText.textContent = 'Menjalankan Dekripsi Balik (InvShiftRows → InvSubBytes → AddRoundKey → InvMixColumns)...';
                procProgressBar.style.width = '78%';
                logMessage('Menjalankan dekripsi balik seluruh blok ciphertext (.rda) untuk validasi integritas...', 'text-success');
            }, Math.min(4500, Math.max(2200, estSec * 450)));

            // Progress halus mendekati 95% selama server masih memproses agar tidak tampak macet
            var currentPct = 18;
            setInterval(function() {
                var elapsedSec = (performance.now() - startTime) / 1000;
                var targetPct = Math.min(95, Math.round(18 + (elapsedSec / estSec) * 77));
                if (targetPct > currentPct) {
                    currentPct = targetPct;
                    procProgressBar.style.width = currentPct + '%';
                }
            }, 350);
        });
    }
});

// Fungsi Buka/Tutup Semua Accordion Putaran AES
function toggleAccordionAll(accordionId, openAll) {
    var container = document.getElementById(accordionId);
    if (!container) return;
    container.querySelectorAll('.accordion-collapse').forEach(function(el) {
        var bsCollapse = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
        if (openAll) bsCollapse.show();
        else bsCollapse.hide();
    });
}

// Fungsi Download Berkas Hasil Pengujian yang baru selesai diuji (tidak otomatis download)
function downloadCipherFile(algo) {
    @if (isset($savedId) && $savedId)
        var url = "{{ url('adm/download_pengujian_file') }}/{{ $savedId }}/cipher/" + algo;
        window.location.href = url;
    @else
        alert('Silakan pilih berkas dari Riwayat Pengujian di bawah untuk mengunduh.');
    @endif
}

function downloadPlainFile(algo) {
    @if (isset($savedId) && $savedId)
        var url = "{{ url('adm/download_pengujian_file') }}/{{ $savedId }}/plain/" + algo;
        window.location.href = url;
    @else
        alert('Silakan pilih berkas dari Riwayat Pengujian di bawah untuk mengunduh.');
    @endif
}
</script>
@endsection
