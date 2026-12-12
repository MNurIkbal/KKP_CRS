<?php



namespace App\Http\Controllers\Adm;

use App\Exports\Laporan as ExportsLaporan;
use App\Http\Controllers\Controller;
use App\Models\AktifitasModel;
use App\Models\Kekerasan;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;

use App\Models\User;

use App\Models\Laporan;

use App\Models\LaporanLog;
use App\Models\PengaturanModel;
use App\Models\PesanModel;
use App\Models\Template;
use App\Models\Universitas;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller

{

    //

    public function __construct()

    {
        $this->pagetitle = "Laporan Masuk";

        $this->folderLog = "uploads/logs/";
    }

    public function pendamping(Request $request)
    {
        $request->validate([
            'kode_laporan'  =>  'required',
            'nama'  =>  'required',
            'no_hp' =>  'required'
        ], [
            'kode_laporan.required' =>  'Kode Laporan Harus Diisi',
            'nama.required' =>  'Nama Harus Diisi',
            'no_hp.required'    =>  'No Hp Harus Diisi'
        ]);

        Laporan::where('kode_laporan', $request->input('kode_laporan'))->update([
            'nama_pendamping'   =>  Crypt::encryptString($request->input('nama')),
            'no_wa_pendamping'  =>  Crypt::encryptString($request->input('no_hp'))
        ]);

        $laporan = Laporan::where('kode_laporan', $request->input('kode_laporan'))->first();

        $pesan = Auth::user()->name . ' menambahkan pendamping dengan kode laporan  ' . $laporan->kode_laporan . ' dan atas nama' . Crypt::decryptString($laporan->nama) . ' serta  nama pendamping ' . $request->input('nama') . ' no wa' . $request->input('no_hp');
        $status = 'Menambahkan Pendamping';

        AktifitasModel::create([
            'user_id'   =>  Auth::user()->id,
            'pesan' => $pesan,
            'status'    =>  $status,
            'created_at'    =>  Carbon::now()
        ]);

        return redirect()->back()->with('success', 'Pendamping Berhasil Ditambahkan');
    }

    public function update_status_laporans(Request $request)
    {
        $request->validate([
            'catatan'   =>  'required'
        ], [
            'catatan.required'  =>  'Catatan Harus Diisi'
        ]);

        $id = $request->input('id');

        $laporan = Laporan::where('id', $id)->firstOrFail();

        // Cari atau buat otomatis template jika belum ada di database
        $statusTolak = 'Laporan tidak sesuai dengan tindak kekerasan';
        $template = Template::where('status', $statusTolak)->first();
        if (!$template) {
            $template = Template::create([
                'status' => $statusTolak,
                'deskripsi_status' => 'Laporan yang diajukan tidak memenuhi kriteria tindak kekerasan atau tidak cukup bukti sesuai pedoman penanganan Satgas PPKPT.'
            ]);
        }
        $status = $template->status;
        $deskripsi = $template->deskripsi_status ?? 'Laporan tidak sesuai dengan tindak kekerasan';

        $log = new LaporanLog();
        $log->kode_laporan = $laporan->kode_laporan;
        $log->deskripsi_laporan = Crypt::encryptString($deskripsi);
        $log->status_laporan = Crypt::encryptString($status);
        $log->tgl_batas_proses = Carbon::now()->addDays(7);
        $log->save();

        if (!Schema::hasColumn('laporan', 'ket')) {
            Schema::table('laporan', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->text('ket')->nullable()->after('status_laporan');
            });
        }

        Laporan::where('id', $id)->update([
            'status_laporan'  =>  Crypt::encryptString($status),
            'ket'   =>  Crypt::encryptString($request->input('catatan')),
            'updated_at' =>  Carbon::now(),
        ]);

        $data = [
            'log' => $log,
            'template' => Template::where('status', $status)->get(),
            'pengaturan'    =>  PengaturanModel::first(),
            'laporan'   =>  $laporan
        ];

        try {
            Mail::send('email.updatestatus', $data, function ($message) use ($laporan) {
                $message->to(Crypt::decryptString($laporan->email), Crypt::decryptString($laporan->nama))
                    ->subject('Status Laporan PPKS Telah Diperbarui');
            });
        } catch (\Exception $e) {
            // Lanjutkan jika konfigurasi email gagal agar proses status tetap berhasil
        }

        // log
        $pesan = Auth::user()->name . ' tidak menyetujui laporan ini karena laporan tidak sesuai dengan tindak kekerasan dengan kode laporan ' . $laporan->kode_laporan . ' dan atas nama' . Crypt::decryptString($laporan->nama);
        $status = 'Laporan tidak sesuai dengan tindak kekerasan';
        AktifitasModel::create([
            'user_id'   =>  Auth::user()->id,
            'pesan' => $pesan,
            'status'    =>  $status,
            'created_at'    =>  Carbon::now()
        ]);

        return redirect()->back()->with('success', 'Data Berhasil Diupdate');
    }

    public function index()
    {
        $pagetitle = $this->pagetitle;

        if (Auth::user()->level == 'superadmin') {
            $laporan = Laporan::where('merge_laporan_id', null)->orderby('created_at', 'DESC')->get();
        } elseif (Auth::user()->level == "pt") {
            $univ_id = Auth::user()->universitas_id;
            $laporan = Laporan::where('merge_laporan_id', null)->where('universitas', $univ_id)->orderby('created_at', 'DESC')->get();
        } elseif (Auth::user()->level == "pelapor") {
            $userId = Auth::id();
            $userEmail = Auth::user()->email;
            $laporan = Laporan::where('merge_laporan_id', null)
                ->where(function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                })
                ->orderby('created_at', 'DESC')
                ->get();

            // Jika masih kosong atau ada data lama tanpa user_id, fallback ke pencocokan email
            if ($laporan->isEmpty()) {
                $laporan = Laporan::where('merge_laporan_id', null)->get()->filter(function ($item) use ($userId, $userEmail) {
                    if (!empty($item->user_id) && $item->user_id == $userId) {
                        return true;
                    }
                    try {
                        return strtolower(trim(Crypt::decryptString($item->email))) === strtolower(trim($userEmail));
                    } catch (\Exception $e) {
                        return false;
                    }
                });
            }
        } else {
            $laporan = Laporan::where('merge_laporan_id', null)->where('mitra', "Mitra")->orderby('created_at', 'DESC')->get();
        }
        $universitas = Universitas::orderby('nama', 'ASC')->get();
        $kekerasan = Kekerasan::all();
        return view('Admin.laporan.index', compact('laporan', 'pagetitle', 'universitas', 'kekerasan'));
    }

    public function filter(Request $request)
    {
        $pt = $request->input('pt');
        $kekerasan = $request->input('kekerasan');

        $pagetitle = $this->pagetitle;

        if (Auth::user()->level == 'superadmin') {
            if ($pt == "All") {
                $laporan = Laporan::where('merge_laporan_id', null)->where('jenis_kekerasan', $kekerasan)->orderby('created_at', 'DESC')->get();
            } else {
                $laporan = Laporan::where('merge_laporan_id', null)->where('jenis_kekerasan', $kekerasan)->where('universitas', $pt)->orderby('created_at', 'DESC')->get();
            }

            if ($kekerasan == "All") {
                $laporan = Laporan::where('merge_laporan_id', null)->where('universitas', $pt)->orderby('created_at', 'DESC')->get();
            } else {
                $laporan = Laporan::where('merge_laporan_id', null)->where('jenis_kekerasan', $kekerasan)->where('universitas', $pt)->orderby('created_at', 'DESC')->get();
            }

            if($kekerasan == "All" && $pt == "All") {
                $laporan = Laporan::where('merge_laporan_id', null)->orderby('created_at', 'DESC')->get();
            }
        } elseif (Auth::user()->level == "pt") {
            $univ_id = Auth::user()->universitas_id;
            $laporan = Laporan::where('merge_laporan_id', null)->where('universitas', $univ_id)->orderby('created_at', 'DESC')->get();
        } else {
            $laporan = Laporan::where('merge_laporan_id', null)->where('mitra', "Mitra")->orderby('created_at', 'DESC')->get();
        }
        $universitas = Universitas::orderby('nama', 'ASC')->get();
        $kekerasan = Kekerasan::all();
        return view('Admin.laporan.index', compact('laporan', 'pagetitle', 'universitas', 'kekerasan'));
    }

    public function chat_admin(Request $request)
    {
        $request->validate([
            'pesan' =>  'required',
            'id'    =>  'required'
        ]);

        $check = Laporan::where('id', $request->input('id'))->first();
        if (!$check) {
            return abort(404);
        }


        $senderStatus = Auth::user()->level === 'pelapor' ? 'Pelapor' : 'Admin';

        PesanModel::create([
            'laporan_id'    => $request->input('id'),
            'nama'  =>  Auth::user()->name,
            'pesan' =>  $request->input('pesan'),
            'status'    =>  $senderStatus,
            'created_at'    =>  Carbon::now()
        ]);
        return redirect()->back();
    }


    public function show($kode)

    {

        $pagetitle = $this->pagetitle;

        $laporan = Laporan::where('kode_laporan', $kode)->firstorfail();

        $logs = LaporanLog::where('kode_laporan', $kode)->orderby('created_at', 'asc')->get();

        //ambil status laporan

        $statuslaporan = Template::get();
        $chat = PesanModel::where('laporan_id', $laporan->id)->get();

        // kirim email
        $universitas = Universitas::where('id', $laporan->universitas)->first();
        $jenis = Kekerasan::where('id', $laporan->jenis_kekerasan)->first();
        $identitasDokumen = \App\Models\DokumenIdentitas::where('id', $laporan->jenis_identitas)->first();

        $hasilDekripsiMap = [];
        try {
            \App\Models\HasilDekripsiModel::ensureTableExists();
            $logIds = $logs->pluck('id')->map(fn($id) => (string) $id)->toArray();
            $records = \App\Models\HasilDekripsiModel::where(function ($q) use ($laporan, $logIds) {
                $q->where(function ($sub) use ($laporan) {
                    $sub->where('model_type', 'laporan')->where('model_id', (string) $laporan->id);
                });
                if (!empty($logIds)) {
                    $q->orWhere(function ($sub) use ($logIds) {
                        $sub->where('model_type', 'log')->whereIn('model_id', $logIds);
                    });
                }
            })->get();

            foreach ($records as $rec) {
                $key = $rec->model_type . ':' . $rec->model_id . ':' . $rec->doc_type;
                $hasilDekripsiMap[$key] = [
                    'nama_file_rda' => $rec->nama_file_rda,
                    'ukuran_file_rda' => $rec->ukuran_file_rda,
                    'nama_file_original' => $rec->nama_file_original,
                    'ukuran_file_original' => $rec->ukuran_file_original,
                    'waktu_dekripsi' => $rec->waktu_dekripsi,
                    'aes_algorithm' => $rec->aes_algorithm,
                ];
            }
        } catch (\Exception $e) {}

        return view('Admin.laporan.detail', compact('logs', 'pagetitle', 'laporan', 'statuslaporan', 'chat', 'universitas', 'jenis', 'identitasDokumen', 'hasilDekripsiMap'));
    }

    public function hapus_logs_laporan(Request $request)
    {
        $id = $request->input('id');
        $lap = LaporanLog::find($id);
        $ma = Laporan::where('kode_laporan', $lap->kode_laporan)->first();
        LaporanLog::where('id', $id)->delete();
        $pesan = Auth::user()->name . ' Menghapus log laporan dengan kode laporan ' . $ma->kode_laporan . ' dan atas nama' . Crypt::decryptString($ma->nama);
        $status = 'Menghapus Log Laporan';
        AktifitasModel::create([
            'user_id'   =>  Auth::user()->id,
            'pesan' => $pesan,
            'status'    =>  $status,
            'created_at'    =>  Carbon::now()
        ]);
        return redirect()->back()->with('success', 'Data Berhasil Dihapus');
    }

    public function tinjau_ulang($id)
    {
        $laporan = Laporan::find($id);
        if (!$laporan) {
            return abort(404);
        }

        $statusObj = Template::where('status', 'Laporan Di Tinjau Ulang')->first();
        if (!$statusObj) {
            $statusObj = Template::create([
                'status' => 'Laporan Di Tinjau Ulang',
                'deskripsi_status' => 'Laporan sedang ditinjau ulang oleh tim PPKPT.'
            ]);
        }
        $statusStr = $statusObj->status;
        $deskripsiStr = $statusObj->deskripsi_status ?? 'Laporan sedang ditinjau ulang oleh tim PPKPT.';

        if (!Schema::hasColumn('laporan', 'ket')) {
            Schema::table('laporan', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->text('ket')->nullable()->after('status_laporan');
            });
        }

        Laporan::where('id', $id)->update([
            'status_laporan'    =>  Crypt::encryptString($statusStr),
            'ket'   =>  null,
            'updated_at'    =>  Carbon::now(),
        ]);

        $log = LaporanLog::create([
            'kode_laporan'  =>  $laporan->kode_laporan,
            'tanggal_diubah'    =>  Carbon::now(),
            'status_laporan'    =>  Crypt::encryptString($statusStr),
            'deskripsi_laporan'  =>  Crypt::encryptString($deskripsiStr),
            'tgl_batas_proses' => Carbon::now()->addDays(7),
            'updated_at'    =>  Carbon::now()
        ]);
        $data = [
            'log' => $log,
            'template' => Template::where('status', $statusStr)->get(),
            'pengaturan'    =>  PengaturanModel::first(),
            'laporan'   =>  $laporan
        ];

        try {
            Mail::send('email.updatestatus', $data, function ($message) use ($laporan) {
                // Tentukan alamat email penerima
                $message->to(Crypt::decryptString($laporan->email), Crypt::decryptString($laporan->nama))
                    ->subject('Status Laporan PPKS Telah Diperbarui');
            });
        } catch (\Exception $e) {
            // Abaikan jika mail server belum disetup
        }

        return redirect()->back()->with('success', 'Data Berhasil Diupdate');
    }

    public function update_status_laporan($status_laporan, $kode_laporan)
    {
        $laporan = Laporan::where('kode_laporan', $kode_laporan)->firstOrFail();

        $statusTolak = 'Laporan tidak sesuai dengan tindak kekerasan';
        $template = Template::where('status', $statusTolak)->first();
        if (!$template) {
            $template = Template::create([
                'status' => $statusTolak,
                'deskripsi_status' => 'Laporan yang diajukan tidak memenuhi kriteria tindak kekerasan atau tidak cukup bukti sesuai pedoman penanganan Satgas PPKPT.'
            ]);
        }

        $statusVerif = 'Sedang diverifikasi';
        $template_dua = Template::where('status', $statusVerif)->first();
        if (!$template_dua) {
            $template_dua = Template::create([
                'status' => $statusVerif,
                'deskripsi_status' => 'Laporan pengaduan telah disetujui dan sedang dalam tahap verifikasi serta penelaahan berkas oleh tim Satgas PPKPT.'
            ]);
        }

        if ($status_laporan == 1) {
            $status = $template_dua->status;
            $deskripsi = $template_dua->deskripsi_status;
            $log = new LaporanLog();
            $log->kode_laporan = $kode_laporan;
            $log->deskripsi_laporan = Crypt::encryptString($deskripsi);
            $log->status_laporan = Crypt::encryptString($status);
            $log->tgl_batas_proses = Carbon::now()->addDays(7);
            $log->save();
        } else {
            $status = $template->status;
            $deskripsi = $template->deskripsi_status;
            $log = new LaporanLog();
            $log->kode_laporan = $kode_laporan;
            $log->deskripsi_laporan = Crypt::encryptString($deskripsi);
            $log->status_laporan = Crypt::encryptString($status);
            $log->tgl_batas_proses = Carbon::now()->addDays(7);
            $log->save();
        }

        $laporan->status_laporan = Crypt::encryptString($status);
        $laporan->save();

        $data = [
            'log' => $log,
            'template' => Template::where('status', $status)->get(),
            'pengaturan' => PengaturanModel::first(),
            'laporan' => $laporan
        ];

        try {
            Mail::send('email.updatestatus', $data, function ($message) use ($laporan) {
                $message->to(Crypt::decryptString($laporan->email), Crypt::decryptString($laporan->nama))
                    ->subject('Status Laporan PPKS Telah Diperbarui');
            });
        } catch (\Exception $e) {
            // Lanjutkan jika mail server belum aktif
        }

        // log
        if ($status_laporan == 1) {
            $pesan = Auth::user()->name . ' menerima laporan dengan kode laporan ' . $laporan->kode_laporan . ' dan atas nama' . Crypt::decryptString($laporan->nama);
            $statusLog = 'Menerima Laporan Masuk';
        } else {
            $pesan = Auth::user()->name . ' tidak menyetujui laporan ini karena laporan tidak sesuai dengan tindak kekerasan dengan kode laporan ' . $laporan->kode_laporan . ' dan atas nama' . Crypt::decryptString($laporan->nama);
            $statusLog = 'Laporan tidak sesuai dengan tindak kekerasan';
        }
        AktifitasModel::create([
            'user_id'   =>  Auth::user()->id,
            'pesan' => $pesan,
            'status'    =>  $status,
            'created_at'    =>  Carbon::now()
        ]);

        return redirect()->back()->with('success', 'Data Berhasil Diupdate');
    }

    public function ganti_laporan($kategori)
    {
        // Ubah kategori jika diperlukan
        if ($kategori == "Dosen") {
            $kategori = "Dosen/Tenaga Pendidik";
        } elseif ($kategori == "All") {
            return redirect()->to('adm/laporan');
        }

        // Simpan kategori yang telah disesuaikan dalam variabel baru
        $targetKategori = $kategori;

        // Filter laporan berdasarkan kategori
        $laporan = Laporan::where('merge_laporan_id', null)->get()->filter(function ($laporan) use ($targetKategori) {
            return Crypt::decryptString($laporan->kategori) == $targetKategori;
        });

        $pagetitle = "$this->pagetitle";


        return view('Admin.laporan.ganti', compact('laporan', 'pagetitle', 'kategori'));
    }


    public function hapus_laporan($kode_laporan)
    {
        $check = Laporan::where('kode_laporan', $kode_laporan)->first();
        if (!$check) {
            return abort(404);
        }

        $pesan = Auth::user()->name . ' menghapus laporan dengan kode ' . $check->kode_laporan . ' dan atas nama' . Crypt::decryptString($check->nama);
        $status = 'Menghapus Laporan';
        AktifitasModel::create([
            'user_id'   =>  Auth::user()->id,
            'pesan' => $pesan,
            'status'    =>  $status,
            'created_at'    =>  Carbon::now()
        ]);

        LaporanLog::where('kode_laporan', $kode_laporan)->delete();
        Laporan::where('kode_laporan', $kode_laporan)->delete();

        return redirect()->back()->with('success', 'Data Berhasil Dihapus');
    }



    public function update(Request $request)

    {

        $request->validate([
            'status_laporan'    => 'required',
            'upload_file'       => 'mimes:jpeg,jpg,png,pdf,zip,mp4,mp3|max:20024',
            'deskripsi_laporan' => 'required',
            'tgl_batas_proses'  => 'required|date'
        ], [
            'status_laporan.required'     => 'Status laporan wajib diisi.',
            'upload_file.mimes'           => 'File harus berupa jpeg, jpg, png, pdf, zip, mp4, atau mp3.',
            'upload_file.max'             => 'Ukuran file maksimal 20 MB.',
            'deskripsi_laporan.required'  => 'Deskripsi laporan wajib diisi.',
            'tgl_batas_proses.required'   => 'Tanggal batas proses wajib diisi.',
            'tgl_batas_proses.date'       => 'Tanggal batas proses harus berupa format tanggal yang valid.',
        ]);



        $kode_laporan = $request->kode_laporan;

        $status_laporan = $request->status_laporan;

        //simpan ke tabel laporanlog dan laporan

        $log = new LaporanLog();
        $log->kode_laporan = $kode_laporan;
        $log->deskripsi_laporan = Crypt::encryptString($request->deskripsi_laporan);
        $log->status_laporan = Crypt::encryptString($status_laporan);
        $log->tgl_batas_proses = $request->tgl_batas_proses;
        $password_file = $request->input('password_file');
        $log->password_file = $password_file; // Store plaintext to recover key

        // Ambil algoritma AES aktif dari Pengaturan sistem (AES-128 atau AES-256)
        $pengaturanAktif = PengaturanModel::orderby('id', 'DESC')->first();
        $aesAlgo = $pengaturanAktif->aes_algorithm ?? 'AES-128';

        // Pastikan kolom aes_algorithm ada di tabel laporan_log
        if (!Schema::hasColumn('laporan_log', 'aes_algorithm')) {
            try {
                Schema::table('laporan_log', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('aes_algorithm', 20)->default('AES-128')->after('password_file');
                });
            } catch (\Exception $e) {}
        }
        $log->aes_algorithm = $aesAlgo;

        if ($aesAlgo === 'AES-256') {
            $aesKey = hash('sha256', $password_file, true); // 32 bytes (256-bit)
            $aesEngine = new \App\Helpers\AES256($aesKey);
        } else {
            $aesKey = substr(md5($password_file), 0, 16); // 16 bytes (128-bit)
            $aesEngine = new \App\Helpers\AES($aesKey);
        }

        $totalTime = 0;
        $totalSize = 0;

        if ($request->file('upload_file')) {
            $file = $request->file('upload_file');
            $nowTimestamp = now()->timestamp;
            $fileName = "{$nowTimestamp}-{$file->getClientOriginalName()}";

            $sourcePath = $file->getPathname();
            $fileSize = filesize($sourcePath);
            $totalSize += $fileSize;

            $startTime = microtime(true);
            $mod = $fileSize % 16;
            $banyak = ($mod == 0) ? ($fileSize / 16) : ((($fileSize - $mod) / 16) + 1);

            $destinationDir = public_path($this->folderLog);
            if (!file_exists($destinationDir)) {
                mkdir($destinationDir, 0777, true);
            }

            $fileSource = fopen($sourcePath, 'rb');
            $fileOutput = fopen(public_path($this->folderLog . $fileName), 'wb');
            ini_set('max_execution_time', -1);
            ini_set('memory_limit', -1);
            for($bawah=0; $bawah<$banyak; $bawah++){
                $data = fread($fileSource, 16);
                $cipher = $aesEngine->encrypt($data);
                fwrite($fileOutput, $cipher);
            }
            fclose($fileSource);
            fclose($fileOutput);

            $endTime = microtime(true);
            $totalTime += ($endTime - $startTime);

            $log->upload_file   = Crypt::encryptString($this->folderLog . $fileName);
            $log->waktu_enkripsi = number_format($totalTime, 3);
            $log->ukuran_file = number_format($totalSize / 1048576, 2);
        }

        if ($log->save()) {

            //simpan ke laporan

            $laporan = Laporan::where('kode_laporan', $kode_laporan)->firstorfail();

            $laporan->status_laporan = Crypt::encryptString($status_laporan);

            $laporan->save();



            //kirim email nih

            //kirim email
            $data = [
                'log' => $log,
                'template' => Template::where('status', $status_laporan)->get(),
                'laporan'   =>  $laporan,
                'pengaturan'    =>  PengaturanModel::first(),
            ];


            Mail::send('email.updatestatus', $data, function ($message) use ($laporan) {

                // Tentukan alamat email penerima

                $message->to(Crypt::decryptString($laporan->email), Crypt::decryptString($laporan->nama))

                    ->subject('Status Laporan PPKS Telah Diperbarui');
            });

            $pesan = Auth::user()->name . ' mengupdate laporan dengan  ' . $laporan->kode_laporan . ' dan atas nama' . Crypt::decryptString($laporan->nama) . ' menjadi status ' . $request->input('status_laporan');
            $status = 'Mengupdate Log Laporan';

            AktifitasModel::create([
                'user_id'   =>  Auth::user()->id,
                'pesan' => $pesan,
                'status'    =>  $status,
                'created_at'    =>  Carbon::now()
            ]);

            $sizeInMB = number_format($totalSize / 1048576, 2);
            $timeInSec = number_format($totalTime, 3);
            return redirect()->route('laporan.show', $kode_laporan)->with('success', "Log Berhasil Diinput. Enkripsi {$aesAlgo} sukses. Waktu: {$timeInSec}s, Ukuran: {$sizeInMB}MB");
        }
    }

    public function export_laporan(Request $request)
    {
        $request->validate([
            'mulai' => 'required|date',
            'akhir' => 'required|date|after_or_equal:mulai',
        ], [
            'mulai.required' => 'Tanggal mulai wajib diisi.',
            'mulai.date' => 'Tanggal mulai harus berupa tanggal yang valid.',

            'akhir.required' => 'Tanggal akhir wajib diisi.',
            'akhir.date' => 'Tanggal akhir harus berupa tanggal yang valid.',
            'akhir.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.',
        ]);

        $mulai = $request->input('mulai');
        $akhir = $request->input('akhir');

        $user = Auth::user();
        $query = Laporan::whereBetween('created_at', [$mulai, $akhir]);

        if ($user->level == "pt") {
            $query->where('universitas', $user->universitas_id);
            $namaFile = "laporan_" . ($user->universitasRel->nama ?? 'kampus') . "_{$mulai}_{$akhir}.xlsx";
        } elseif ($user->level == "pelapor") {
            $query->where('user_id', $user->id);
            $namaFile = "laporan_saya_{$mulai}_{$akhir}.xlsx";
        } else {
            // Superadmin: Semua data tanpa filter universitas/user_id
            $namaFile = "laporan_semua_{$mulai}_{$akhir}.xlsx";
        }

        $laporanCount = $query->count();

        // Fallback cek untuk pelapor jika data lama belum terisi user_id
        if ($user->level == "pelapor" && $laporanCount === 0) {
            $userEmail = $user->email;
            $laporanCount = Laporan::whereBetween('created_at', [$mulai, $akhir])->get()->filter(function ($item) use ($userEmail) {
                try {
                    return strtolower(trim(Crypt::decryptString($item->email))) === strtolower(trim($userEmail));
                } catch (\Exception $e) {
                    return false;
                }
            })->count();
        }

        if ($laporanCount === 0) {
            return redirect()->back()->with('error', 'Tidak ada data laporan yang ditemukan pada rentang tanggal tersebut.');
        }

        return Excel::download(new ExportsLaporan($mulai, $akhir), $namaFile);
    }

    /**
     * Menu Khusus Enkripsi & Dekripsi Berkas Laporan
     */
    public function dekripsi_berkas()
    {
        $pagetitle = "Enkripsi & Dekripsi Berkas";
        $user = Auth::user();

        if ($user->level == 'superadmin') {
            $laporans = Laporan::where(function($q) {
                $q->whereNotNull('upload_identitas')->orWhereNotNull('upload_bukti');
            })->orderBy('created_at', 'DESC')->get();
        } elseif ($user->level == 'pt') {
            $laporans = Laporan::where('universitas', $user->universitas_id)
                ->where(function($q) {
                    $q->whereNotNull('upload_identitas')->orWhereNotNull('upload_bukti');
                })->orderBy('created_at', 'DESC')->get();
        } else {
            // Pelapor
            $laporans = Laporan::where(function($q) use ($user) {
                $q->where('user_id', $user->id);
            })->where(function($q) {
                $q->whereNotNull('upload_identitas')->orWhereNotNull('upload_bukti');
            })->orderBy('created_at', 'DESC')->get();
        }

        return view('Admin.laporan.dekripsi_berkas', compact('pagetitle', 'laporans'));
    }

    /**
     * Download Berkas Asli Terenkripsi AES dengan Ekstensi .rda
     */
    public function download_berkas_enkripsi(Request $request)
    {
        $encryptedPath = $request->query('path');
        if (!$encryptedPath) {
            return back()->with('error', 'Parameter berkas tidak valid.');
        }

        try {
            $relativePath = Crypt::decryptString($encryptedPath);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memvalidasi path berkas.');
        }

        $fullPath = public_path($relativePath);
        if (!file_exists($fullPath)) {
            return back()->with('error', 'Berkas ciphertext tidak ditemukan di server.');
        }

        $baseName = pathinfo($fullPath, PATHINFO_FILENAME);
        $downloadName = $baseName . '.rda';

        return response()->download($fullPath, $downloadName, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"'
        ]);
    }

    /**
     * Halaman Analisis & Cara Kerja Enkripsi - Dekripsi AES-256
     */
    public function cara_kerja_kriptografi($kode_laporan)
    {
        $laporan = Laporan::where('kode_laporan', $kode_laporan)->firstOrFail();
        $usedAlgo = !empty($laporan->aes_algorithm) ? $laporan->aes_algorithm : 'AES-128';
        $pagetitle = "Cara Kerja Enkripsi & Dekripsi " . $usedAlgo;

        // Data file identitas
        $fileIdentitasInfo = null;
        if ($laporan->upload_identitas) {
            try {
                $decPathId = Crypt::decryptString($laporan->upload_identitas);
                $fullPathId = public_path($decPathId);
                if (file_exists($fullPathId)) {
                    $bytes = filesize($fullPathId);
                    $mod16 = $bytes % 16;
                    $blocks = ($mod16 == 0) ? ($bytes / 16) : ((($bytes - $mod16) / 16) + 1);
                    $paddingBytes = ($mod16 == 0) ? 0 : (16 - $mod16);
                    
                    // Ambil sampel 32 bytes pertama ciphertext
                    $fp = fopen($fullPathId, 'rb');
                    $sampleRaw = fread($fp, 32);
                    fclose($fp);

                    $fileIdentitasInfo = [
                        'filename' => basename($fullPathId),
                        'relative_path' => $decPathId,
                        'size_bytes' => $bytes,
                        'size_formatted' => $bytes >= 1048576 ? number_format($bytes / 1048576, 2) . ' MB' : number_format($bytes / 1024, 2) . ' KB',
                        'blocks_count' => $blocks,
                        'padding_bytes' => $paddingBytes,
                        'hex_sample' => chunk_split(bin2hex($sampleRaw), 2, ' ')
                    ];
                }
            } catch (\Exception $e) {}
        }

        // Data file bukti
        $fileBuktiInfo = null;
        if ($laporan->upload_bukti) {
            try {
                $decPathBk = Crypt::decryptString($laporan->upload_bukti);
                $fullPathBk = public_path($decPathBk);
                if (file_exists($fullPathBk)) {
                    $bytes = filesize($fullPathBk);
                    $mod16 = $bytes % 16;
                    $blocks = ($mod16 == 0) ? ($bytes / 16) : ((($bytes - $mod16) / 16) + 1);
                    $paddingBytes = ($mod16 == 0) ? 0 : (16 - $mod16);

                    $fp = fopen($fullPathBk, 'rb');
                    $sampleRaw = fread($fp, 32);
                    fclose($fp);

                    $fileBuktiInfo = [
                        'filename' => basename($fullPathBk),
                        'relative_path' => $decPathBk,
                        'size_bytes' => $bytes,
                        'size_formatted' => $bytes >= 1048576 ? number_format($bytes / 1048576, 2) . ' MB' : number_format($bytes / 1024, 2) . ' KB',
                        'blocks_count' => $blocks,
                        'padding_bytes' => $paddingBytes,
                        'hex_sample' => chunk_split(bin2hex($sampleRaw), 2, ' ')
                    ];
                }
            } catch (\Exception $e) {}
        }

        // Analisis kunci enkripsi sesuai algoritma yang digunakan saat enkripsi laporan ini
        $isAes256 = ($usedAlgo === 'AES-256');
        $keyRaw = !empty($laporan->password_file) ? $laporan->password_file : 'CRS2026';

        if ($isAes256) {
            $digestHash = hash('sha256', $keyRaw);
            $aesKeyBytes = hash('sha256', $keyRaw, true); // 32 bytes (256-bit)
            $aesEngine = new \App\Helpers\AES256($aesKeyBytes);
            $round0Key16 = substr($aesKeyBytes, 0, 16);
        } else {
            $digestHash = md5($keyRaw);
            $aesKeyBytes = substr($digestHash, 0, 16); // 16 bytes (128-bit)
            $aesEngine = new \App\Helpers\AES($aesKeyBytes);
            $round0Key16 = $aesKeyBytes;
        }
        $keyHex = strtoupper(bin2hex($aesKeyBytes));
        $sBoxHelper = new \App\Helpers\AES(substr(md5($keyRaw), 0, 16));

        // Simulasi & Tracing Matematis Blok 1 Riil dari File Terpilih (bisa pilih ?file=identitas atau ?file=bukti)
        $selectedFileType = request()->query('file', 'identitas');
        $targetTracePath = null;
        $selectedFileLabel = 'Dokumen Identitas (KTP/KTM)';
        if ($selectedFileType === 'bukti' && !empty($fileBuktiInfo)) {
            $targetTracePath = public_path($fileBuktiInfo['relative_path']);
            $selectedFileLabel = 'Dokumen Bukti Kejadian';
        } elseif (!empty($fileIdentitasInfo)) {
            $targetTracePath = public_path($fileIdentitasInfo['relative_path']);
            $selectedFileType = 'identitas';
            $selectedFileLabel = 'Dokumen Identitas (KTP/KTM)';
        } elseif (!empty($fileBuktiInfo)) {
            $targetTracePath = public_path($fileBuktiInfo['relative_path']);
            $selectedFileType = 'bukti';
            $selectedFileLabel = 'Dokumen Bukti Kejadian';
        }

        $formatStateMatrix = function (array $state) {
            $mat = [];
            for ($r = 0; $r < 4; $r++) {
                $row = [];
                for ($c = 0; $c < 4; $c++) {
                    $row[] = strtoupper(sprintf('%02x', $state[$r][$c] & 0xFF));
                }
                $mat[] = $row;
            }
            return $mat;
        };

        $stateToLinearHex = function (array $state) {
            $bytes = [];
            for ($c = 0; $c < 4; $c++) {
                for ($r = 0; $r < 4; $r++) {
                    $bytes[] = strtoupper(sprintf('%02x', $state[$r][$c] & 0xFF));
                }
            }
            return implode(' ', $bytes);
        };

        $bytesToStateColMajor = function (string $bytes16) {
            $st = [];
            $idx = 0;
            for ($c = 0; $c < 4; $c++) {
                for ($r = 0; $r < 4; $r++) {
                    $st[$r][$c] = isset($bytes16[$idx]) ? ord($bytes16[$idx]) : 0;
                    $idx++;
                }
            }
            return $st;
        };

        $getRoundKey = function ($engine, int $round) use ($formatStateMatrix, $stateToLinearHex) {
            $rk = [];
            for ($r = 0; $r < 4; $r++) {
                for ($c = 0; $c < 4; $c++) {
                    $rk[$r][$c] = $engine->w[$r][$round * 4 + $c] & 0xFF;
                }
            }
            return [
                'round' => $round,
                'matrix' => $formatStateMatrix($rk),
                'hex' => $stateToLinearHex($rk),
            ];
        };

        $nr = $isAes256 ? 14 : 10;
        $roundKeys = [];
        for ($r = 0; $r <= $nr; $r++) {
            $roundKeys[$r] = $getRoundKey($aesEngine, $r);
        }

        $stepTrace = null;
        if ($targetTracePath && file_exists($targetTracePath)) {
            $fp = fopen($targetTracePath, 'rb');
            $block1CipherRaw = fread($fp, 16);
            fclose($fp);

            if (strlen($block1CipherRaw) == 16) {
                // Dekripsi 1 blok penuh untuk mendapatkan 16-byte plaintext asli Blok 1
                $plainBlock1 = $aesEngine->decrypt($block1CipherRaw);

                $plainInitState = $bytesToStateColMajor($plainBlock1);
                $cipherInitState = $bytesToStateColMajor($block1CipherRaw);

                // === A. TRACING ENKRIPSI STEP-BY-STEP (Plaintext -> Ciphertext) ===
                $encRounds = [];
                $st = $plainInitState;
                $aesEngine->pos_w = 0;
                $st = $aesEngine->AddRoundKey($st);
                $encRounds[] = [
                    'round' => 0,
                    'type' => 'initial',
                    'title' => 'Round 0 (Initial AddRoundKey)',
                    'round_key' => $roundKeys[0],
                    'after_add_round_key' => $formatStateMatrix($st),
                    'output_hex' => $stateToLinearHex($st),
                ];

                for ($r = 1; $r < $nr; $r++) {
                    $afterSub = $aesEngine->SubByte($st);
                    $afterShift = $aesEngine->ShiftRow($afterSub);
                    $afterMix = $aesEngine->MixColumns($afterShift);
                    $aesEngine->pos_w = $r * 4;
                    $st = $aesEngine->AddRoundKey($afterMix);

                    $encRounds[] = [
                        'round' => $r,
                        'type' => 'main',
                        'title' => "Round {$r} (SubBytes → ShiftRows → MixColumns → AddRoundKey)",
                        'subbytes' => $formatStateMatrix($afterSub),
                        'shiftrows' => $formatStateMatrix($afterShift),
                        'mixcolumns' => $formatStateMatrix($afterMix),
                        'round_key' => $roundKeys[$r],
                        'after_add_round_key' => $formatStateMatrix($st),
                        'output_hex' => $stateToLinearHex($st),
                    ];
                }

                // Final Round Enkripsi (tanpa MixColumns)
                $afterSub = $aesEngine->SubByte($st);
                $afterShift = $aesEngine->ShiftRow($afterSub);
                $aesEngine->pos_w = $nr * 4;
                $st = $aesEngine->AddRoundKey($afterShift);
                $encFinalHex = $stateToLinearHex($st);

                $encRounds[] = [
                    'round' => $nr,
                    'type' => 'final',
                    'title' => "Round {$nr} / Final Round (SubBytes → ShiftRows → AddRoundKey, tanpa MixColumns)",
                    'subbytes' => $formatStateMatrix($afterSub),
                    'shiftrows' => $formatStateMatrix($afterShift),
                    'round_key' => $roundKeys[$nr],
                    'after_add_round_key' => $formatStateMatrix($st),
                    'output_hex' => $encFinalHex,
                ];

                // === B. TRACING DEKRIPSI STEP-BY-STEP (Ciphertext -> Plaintext) ===
                $decRounds = [];
                $dst = $cipherInitState;
                $aesEngine->pos_w = $nr * 4;
                $dst = $aesEngine->AddRoundKey($dst);
                $decRounds[] = [
                    'round' => 0,
                    'type' => 'initial',
                    'title' => "Round 0 Inverse (Initial AddRoundKey dengan Round Key {$nr})",
                    'round_key_index' => $nr,
                    'round_key' => $roundKeys[$nr],
                    'after_add_round_key' => $formatStateMatrix($dst),
                    'output_hex' => $stateToLinearHex($dst),
                ];

                for ($r = 1; $r < $nr; $r++) {
                    $rkIdx = $nr - $r;
                    $afterInvShift = $aesEngine->InvShiftRow($dst);
                    $afterInvSub = $aesEngine->InvSubByte($afterInvShift);
                    $aesEngine->pos_w = $rkIdx * 4;
                    $afterAddKey = $aesEngine->AddRoundKey($afterInvSub);
                    $dst = $aesEngine->InvMixColumns($afterAddKey);

                    $decRounds[] = [
                        'round' => $r,
                        'type' => 'main',
                        'title' => "Putaran Balik {$r} (InvShiftRows → InvSubBytes → AddRoundKey K{$rkIdx} → InvMixColumns)",
                        'round_key_index' => $rkIdx,
                        'inv_shiftrows' => $formatStateMatrix($afterInvShift),
                        'inv_subbytes' => $formatStateMatrix($afterInvSub),
                        'round_key' => $roundKeys[$rkIdx],
                        'after_add_round_key' => $formatStateMatrix($afterAddKey),
                        'inv_mixcolumns' => $formatStateMatrix($dst),
                        'output_hex' => $stateToLinearHex($dst),
                    ];
                }

                // Final Round Dekripsi (tanpa InvMixColumns)
                $afterInvShift = $aesEngine->InvShiftRow($dst);
                $afterInvSub = $aesEngine->InvSubByte($afterInvShift);
                $aesEngine->pos_w = 0;
                $dst = $aesEngine->AddRoundKey($afterInvSub);
                $decFinalHex = $stateToLinearHex($dst);

                $decRounds[] = [
                    'round' => $nr,
                    'type' => 'final',
                    'title' => "Putaran Balik {$nr} / Final (InvShiftRows → InvSubBytes → AddRoundKey K0)",
                    'round_key_index' => 0,
                    'inv_shiftrows' => $formatStateMatrix($afterInvShift),
                    'inv_subbytes' => $formatStateMatrix($afterInvSub),
                    'round_key' => $roundKeys[0],
                    'after_add_round_key' => $formatStateMatrix($dst),
                    'output_hex' => $decFinalHex,
                ];

                $stepTrace = [
                    'source_filename' => preg_replace('/^\d+-/', '', basename($targetTracePath)),
                    'source_rda_name' => pathinfo(preg_replace('/^\d+-/', '', basename($targetTracePath)), PATHINFO_FILENAME) . '.rda',
                    'selected_file_type' => $selectedFileType,
                    'selected_file_label' => $selectedFileLabel,
                    'block_index' => 1,
                    'cipher_raw_hex' => $stateToLinearHex($cipherInitState),
                    'cipher_matrix' => $formatStateMatrix($cipherInitState),
                    'plain_raw_hex' => $stateToLinearHex($plainInitState),
                    'plain_matrix' => $formatStateMatrix($plainInitState),
                    'plain_text_ascii' => preg_replace('/[^\x20-\x7E]/', '.', $plainBlock1),
                    'key_matrix' => $roundKeys[0]['matrix'],
                    'round_keys' => $roundKeys,
                    'encrypt_rounds' => $encRounds,
                    'decrypt_rounds' => $decRounds,
                    'encrypt_verified' => ($encFinalHex === $stateToLinearHex($cipherInitState)),
                    'decrypt_verified' => ($decFinalHex === $stateToLinearHex($plainInitState)),
                ];
            }
        }

        $kriptoInfo = [
            'algo' => $usedAlgo,
            'is_aes256' => $isAes256,
            'rounds' => $isAes256 ? 14 : 10,
            'key_bytes' => $isAes256 ? 32 : 16,
            'key_bits' => $isAes256 ? 256 : 128,
            'hash_name' => $isAes256 ? 'SHA-256' : 'MD5',
            'raw_password' => $keyRaw,
            'digest_hash' => $digestHash,
            'md5_hash' => $digestHash,
            'aes_key_hex' => trim(chunk_split($keyHex, 2, ' ')),
            'waktu_enkripsi' => $laporan->waktu_enkripsi ?? '0.000',
            'waktu_dekripsi' => $laporan->waktu_dekripsi ?? '-',
            'ukuran_file' => $laporan->ukuran_file ?? '0.00',
        ];

        return view('Admin.laporan.cara_kerja_kriptografi', compact('pagetitle', 'laporan', 'fileIdentitasInfo', 'fileBuktiInfo', 'kriptoInfo', 'stepTrace'));
    }

    /**
     * Memastikan tabel terpisah 'pengujian_kriptografi' tersedia di database
     */
    private function checkPengujianTable()
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('pengujian_kriptografi')) {
            try {
                \Illuminate\Support\Facades\Schema::create('pengujian_kriptografi', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->string('nama_file');
                    $table->bigInteger('ukuran_bytes');
                    $table->string('ukuran_formatted');
                    $table->integer('total_blok');
                    $table->string('mode_pengujian'); // both, aes128, aes256
                    $table->string('password_sample')->nullable();
                    
                    // AES-128
                    $table->decimal('aes128_waktu_enc', 8, 4)->nullable();
                    $table->decimal('aes128_waktu_dec', 8, 4)->nullable();
                    $table->decimal('aes128_total_waktu', 8, 4)->nullable();
                    $table->decimal('aes128_throughput_enc', 8, 2)->nullable();
                    $table->decimal('aes128_throughput_dec', 8, 2)->nullable();
                    $table->string('aes128_integritas')->nullable();
                    
                    // AES-256
                    $table->decimal('aes256_waktu_enc', 8, 4)->nullable();
                    $table->decimal('aes256_waktu_dec', 8, 4)->nullable();
                    $table->decimal('aes256_total_waktu', 8, 4)->nullable();
                    $table->decimal('aes256_throughput_enc', 8, 2)->nullable();
                    $table->decimal('aes256_throughput_dec', 8, 2)->nullable();
                    $table->string('aes256_integritas')->nullable();
                    
                    $table->text('sample_state_data')->nullable(); // JSON sample block & hex
                    $table->unsignedBigInteger('user_id')->nullable();
                    $table->timestamps();
                });
            } catch (\Exception $e) {}
        }
    }

    /**
     * Halaman Pengujian Benchmark Enkripsi & Dekripsi AES-128 vs AES-256
     */
    public function pengujian_kriptografi()
    {
        $this->checkPengujianTable();

        $pagetitle = "Pengujian Algoritma AES-128 & AES-256";
        $pengaturan = \App\Models\PengaturanModel::orderby('id', 'DESC')->first();
        $activeAlgo = $pengaturan->aes_algorithm ?? 'AES-128';
        $riwayatPengujian = \App\Models\PengujianKriptografiModel::orderby('id', 'DESC')->get();

        return view('Admin.laporan.pengujian_kriptografi', compact('pagetitle', 'activeAlgo', 'riwayatPengujian'));
    }

    /**
     * Hapus riwayat pengujian kriptografi
     */
    public function hapus_pengujian_kriptografi($id)
    {
        $this->checkPengujianTable();
        $item = \App\Models\PengujianKriptografiModel::find($id);
        if ($item) {
            $item->delete();
            return redirect()->route('adm.pengujian_kriptografi')->with('success', 'Riwayat hasil pengujian berhasil dihapus.');
        }
        return redirect()->route('adm.pengujian_kriptografi')->with('error', 'Data tidak ditemukan.');
    }

    /**
     * Proses pengujian eksekusi enkripsi & dekripsi berkas secara riil
     */
    public function proses_pengujian_kriptografi(Request $request)
    {
        $request->validate([
            'test_file' => 'required|file|max:5120', // Maksimal 5 MB
            'password_kunci' => 'required|min:4',
            'mode_pengujian' => 'required|in:both,aes128,aes256',
        ], [
            'test_file.required' => 'Silakan pilih berkas dokumen yang ingin diuji.',
            'test_file.max' => 'Ukuran berkas maksimal untuk pengujian adalah 5 MB.',
            'password_kunci.required' => 'Kunci / Password pengujian wajib diisi.',
            'password_kunci.min' => 'Kunci minimal 4 karakter.',
        ]);

        $file = $request->file('test_file');
        $fileName = $file->getClientOriginalName();
        $sourcePath = $file->getPathname();
        $fileSize = filesize($sourcePath);
        $password = $request->input('password_kunci');
        $mode = $request->input('mode_pengujian');

        ini_set('max_execution_time', -1);
        ini_set('memory_limit', -1);

        $results = [];

        // 1. Pengujian AES-128 (10 Putaran, Kunci 16 Bytes)
        if ($mode === 'both' || $mode === 'aes128') {
            $key128 = substr(md5($password), 0, 16);
            $aes128Engine = new \App\Helpers\AES($key128);

            // Ukur Waktu Enkripsi
            $fileSource = fopen($sourcePath, 'rb');
            $cipher128 = '';
            $mod = $fileSize % 16;
            $banyak = ($mod == 0) ? ($fileSize / 16) : ((($fileSize - $mod) / 16) + 1);

            $startEnc = microtime(true);
            for ($b = 0; $b < $banyak; $b++) {
                $block = fread($fileSource, 16);
                $cipher128 .= $aes128Engine->encrypt($block);
            }
            $endEnc = microtime(true);
            fclose($fileSource);
            $encTime128 = $endEnc - $startEnc;

            // Ukur Waktu Dekripsi
            $cipherLen = strlen($cipher128);
            $cipherBlocks = $cipherLen / 16;
            $plain128 = '';

            $startDec = microtime(true);
            for ($b = 0; $b < $cipherBlocks; $b++) {
                $cipherBlock = substr($cipher128, $b * 16, 16);
                $plain128 .= $aes128Engine->decrypt($cipherBlock);
            }
            $endDec = microtime(true);
            $decTime128 = $endDec - $startDec;

            // Verifikasi Integritas
            $originalContent = file_get_contents($sourcePath);
            $isMatch128 = (rtrim($plain128, "\0") === rtrim($originalContent, "\0"));

            $trace128 = $this->buildAesBlockTrace(
                $aes128Engine,
                substr($originalContent, 0, 16),
                substr($cipher128, 0, 16),
                10,
                'AES-128',
                'MD5',
                md5($password),
                $password
            );
            $encBytes128 = strlen($cipher128);
            $origBytes128 = strlen(rtrim($plain128, "\0"));

            $results['aes128'] = [
                'nama_algoritma' => 'AES-128 bit',
                'panjang_kunci' => '128 bit (16 bytes)',
                'jumlah_putaran' => '10 Rounds',
                'waktu_enkripsi' => number_format($encTime128, 4),
                'waktu_dekripsi' => number_format($decTime128, 4),
                'total_waktu' => number_format($encTime128 + $decTime128, 4),
                'throughput_enc' => ($encTime128 > 0) ? number_format(($fileSize / 1048576) / $encTime128, 3) : '0',
                'throughput_dec' => ($decTime128 > 0) ? number_format(($fileSize / 1048576) / $decTime128, 3) : '0',
                'throughput_enc_kb' => ($encTime128 > 0) ? number_format(($fileSize / 1024) / $encTime128, 2) : '0',
                'throughput_dec_kb' => ($decTime128 > 0) ? number_format(($fileSize / 1024) / $decTime128, 2) : '0',
                'ukuran_rda' => $encBytes128 >= 1048576 ? number_format($encBytes128 / 1048576, 2) . ' MB (' . number_format($encBytes128) . ' bytes)' : number_format($encBytes128 / 1024, 2) . ' KB (' . number_format($encBytes128) . ' bytes)',
                'ukuran_original' => $origBytes128 >= 1048576 ? number_format($origBytes128 / 1048576, 2) . ' MB (' . number_format($origBytes128) . ' bytes)' : number_format($origBytes128 / 1024, 2) . ' KB (' . number_format($origBytes128) . ' bytes)',
                'integritas' => $isMatch128 ? 'Valid (100% Identik)' : 'Korup / Tidak Sesuai',
                'status_valid' => $isMatch128,
                'sample_cipher_hex' => strtoupper(bin2hex(substr($cipher128, 0, 32))),
                'sample_plain_hex' => strtoupper(bin2hex(substr($plain128, 0, 32))),
                'cipher_matrix' => $trace128['cipher_matrix'],
                'plain_matrix' => $trace128['plain_matrix'],
                'key_hex' => strtoupper(bin2hex($key128)),
                'trace' => $trace128,
            ];
        }

        // 2. Pengujian AES-256 (14 Putaran, Kunci 32 Bytes SHA-256)
        if ($mode === 'both' || $mode === 'aes256') {
            $key256 = hash('sha256', $password, true);
            $aes256Engine = new \App\Helpers\AES256($key256);

            // Ukur Waktu Enkripsi
            $fileSource = fopen($sourcePath, 'rb');
            $cipher256 = '';
            $mod = $fileSize % 16;
            $banyak = ($mod == 0) ? ($fileSize / 16) : ((($fileSize - $mod) / 16) + 1);

            $startEnc = microtime(true);
            for ($b = 0; $b < $banyak; $b++) {
                $block = fread($fileSource, 16);
                $cipher256 .= $aes256Engine->encrypt($block);
            }
            $endEnc = microtime(true);
            fclose($fileSource);
            $encTime256 = $endEnc - $startEnc;

            // Ukur Waktu Dekripsi
            $cipherLen = strlen($cipher256);
            $cipherBlocks = $cipherLen / 16;
            $plain256 = '';

            $startDec = microtime(true);
            for ($b = 0; $b < $cipherBlocks; $b++) {
                $cipherBlock = substr($cipher256, $b * 16, 16);
                $plain256 .= $aes256Engine->decrypt($cipherBlock);
            }
            $endDec = microtime(true);
            $decTime256 = $endDec - $startDec;

            // Verifikasi Integritas
            $originalContent = file_get_contents($sourcePath);
            $isMatch256 = (rtrim($plain256, "\0") === rtrim($originalContent, "\0"));

            $trace256 = $this->buildAesBlockTrace(
                $aes256Engine,
                substr($originalContent, 0, 16),
                substr($cipher256, 0, 16),
                14,
                'AES-256',
                'SHA-256',
                hash('sha256', $password),
                $password
            );
            $encBytes256 = strlen($cipher256);
            $origBytes256 = strlen(rtrim($plain256, "\0"));

            $results['aes256'] = [
                'nama_algoritma' => 'AES-256 bit',
                'panjang_kunci' => '256 bit (32 bytes SHA-256)',
                'jumlah_putaran' => '14 Rounds (FIPS 197)',
                'waktu_enkripsi' => number_format($encTime256, 4),
                'waktu_dekripsi' => number_format($decTime256, 4),
                'total_waktu' => number_format($encTime256 + $decTime256, 4),
                'throughput_enc' => ($encTime256 > 0) ? number_format(($fileSize / 1048576) / $encTime256, 3) : '0',
                'throughput_dec' => ($decTime256 > 0) ? number_format(($fileSize / 1048576) / $decTime256, 3) : '0',
                'throughput_enc_kb' => ($encTime256 > 0) ? number_format(($fileSize / 1024) / $encTime256, 2) : '0',
                'throughput_dec_kb' => ($decTime256 > 0) ? number_format(($fileSize / 1024) / $decTime256, 2) : '0',
                'ukuran_rda' => $encBytes256 >= 1048576 ? number_format($encBytes256 / 1048576, 2) . ' MB (' . number_format($encBytes256) . ' bytes)' : number_format($encBytes256 / 1024, 2) . ' KB (' . number_format($encBytes256) . ' bytes)',
                'ukuran_original' => $origBytes256 >= 1048576 ? number_format($origBytes256 / 1048576, 2) . ' MB (' . number_format($origBytes256) . ' bytes)' : number_format($origBytes256 / 1024, 2) . ' KB (' . number_format($origBytes256) . ' bytes)',
                'integritas' => $isMatch256 ? 'Valid (100% Identik)' : 'Korup / Tidak Sesuai',
                'status_valid' => $isMatch256,
                'sample_cipher_hex' => strtoupper(bin2hex(substr($cipher256, 0, 32))),
                'sample_plain_hex' => strtoupper(bin2hex(substr($plain256, 0, 32))),
                'cipher_matrix' => $trace256['cipher_matrix'],
                'plain_matrix' => $trace256['plain_matrix'],
                'key_hex' => strtoupper(bin2hex($key256)),
                'trace' => $trace256,
            ];
        }

        $fileMetadata = [
            'nama_file' => $fileName,
            'ukuran_bytes' => $fileSize,
            'ukuran_kb' => number_format($fileSize / 1024, 2) . ' KB',
            'ukuran_mb' => number_format($fileSize / 1048576, 3) . ' MB',
            'password_kunci' => $password,
            'total_blok_16' => ceil($fileSize / 16)
        ];

        // Simpan Hasil Berkas Nyata Pengujian (Cipher .rda & Plaintext Dekripsi)
        $testStorageDir = storage_path('app/pengujian_kripto');
        if (!file_exists($testStorageDir)) {
            @mkdir($testStorageDir, 0777, true);
        }

        $sessionTestId = time() . '_' . uniqid();
        $cipher128Path = null;
        $plain128Path = null;
        $cipher256Path = null;
        $plain256Path = null;

        if (isset($cipher128)) {
            $cipher128File = $testStorageDir . '/' . $sessionTestId . '_aes128_' . $fileName . '.rda';
            file_put_contents($cipher128File, $cipher128);
            $cipher128Path = $cipher128File;

            $plain128File = $testStorageDir . '/' . $sessionTestId . '_aes128_dekripsi_' . $fileName;
            file_put_contents($plain128File, rtrim($plain128, "\0"));
            $plain128Path = $plain128File;
        }

        if (isset($cipher256)) {
            $cipher256File = $testStorageDir . '/' . $sessionTestId . '_aes256_' . $fileName . '.rda';
            file_put_contents($cipher256File, $cipher256);
            $cipher256Path = $cipher256File;

            $plain256File = $testStorageDir . '/' . $sessionTestId . '_aes256_dekripsi_' . $fileName;
            file_put_contents($plain256File, rtrim($plain256, "\0"));
            $plain256Path = $plain256File;
        }

        // Simpan Hasil Pengujian ke Tabel Terpisah 'pengujian_kriptografi'
        $this->checkPengujianTable();
        $savedId = null;
        try {
            $savedRecord = \App\Models\PengujianKriptografiModel::create([
                'nama_file' => $fileName,
                'ukuran_bytes' => $fileSize,
                'ukuran_formatted' => $fileMetadata['ukuran_kb'] . ' (' . $fileMetadata['ukuran_mb'] . ')',
                'total_blok' => $fileMetadata['total_blok_16'],
                'mode_pengujian' => $mode,
                'password_sample' => $password,
                
                // AES-128 Data
                'aes128_waktu_enc' => isset($results['aes128']) ? floatval(str_replace(',', '', $results['aes128']['waktu_enkripsi'])) : null,
                'aes128_waktu_dec' => isset($results['aes128']) ? floatval(str_replace(',', '', $results['aes128']['waktu_dekripsi'])) : null,
                'aes128_total_waktu' => isset($results['aes128']) ? floatval(str_replace(',', '', $results['aes128']['total_waktu'])) : null,
                'aes128_throughput_enc' => isset($results['aes128']) ? floatval(str_replace(',', '', $results['aes128']['throughput_enc'])) : null,
                'aes128_throughput_dec' => isset($results['aes128']) ? floatval(str_replace(',', '', $results['aes128']['throughput_dec'])) : null,
                'aes128_integritas' => isset($results['aes128']) ? $results['aes128']['integritas'] : null,
                
                // AES-256 Data
                'aes256_waktu_enc' => isset($results['aes256']) ? floatval(str_replace(',', '', $results['aes256']['waktu_enkripsi'])) : null,
                'aes256_waktu_dec' => isset($results['aes256']) ? floatval(str_replace(',', '', $results['aes256']['waktu_dekripsi'])) : null,
                'aes256_total_waktu' => isset($results['aes256']) ? floatval(str_replace(',', '', $results['aes256']['total_waktu'])) : null,
                'aes256_throughput_enc' => isset($results['aes256']) ? floatval(str_replace(',', '', $results['aes256']['throughput_enc'])) : null,
                'aes256_throughput_dec' => isset($results['aes256']) ? floatval(str_replace(',', '', $results['aes256']['throughput_dec'])) : null,
                'aes256_integritas' => isset($results['aes256']) ? $results['aes256']['integritas'] : null,
                
                'sample_state_data' => json_encode([
                    'session_id' => $sessionTestId,
                    'cipher128_file' => $cipher128Path,
                    'plain128_file' => $plain128Path,
                    'cipher256_file' => $cipher256Path,
                    'plain256_file' => $plain256Path,
                    'aes128_cipher_sample' => $results['aes128']['sample_cipher_hex'] ?? null,
                    'aes256_cipher_sample' => $results['aes256']['sample_cipher_hex'] ?? null,
                ]),
                'user_id' => \Illuminate\Support\Facades\Auth::id() ?? null,
            ]);
            $savedId = $savedRecord->id;
        } catch (\Exception $e) {
            // Abaikan jika ada error penyimpanan log
        }

        $pagetitle = "Hasil Pengujian Enkripsi & Dekripsi AES";
        $pengaturan = \App\Models\PengaturanModel::orderby('id', 'DESC')->first();
        $activeAlgo = $pengaturan->aes_algorithm ?? 'AES-128';
        $riwayatPengujian = \App\Models\PengujianKriptografiModel::orderby('id', 'DESC')->get();

        return view('Admin.laporan.pengujian_kriptografi', compact('pagetitle', 'results', 'fileMetadata', 'mode', 'activeAlgo', 'riwayatPengujian', 'savedId'));
    }

    /**
     * Helper: Bangun Tracing Step-by-Step Lengkap (Enkripsi, Dekripsi, & Key Schedule) untuk Blok 1 (16 Bytes)
     */
    private function buildAesBlockTrace($aesEngine, string $plainBlock1, string $cipherBlock1, int $nr, string $algoLabel, string $hashName, string $digestHash, string $password): array
    {
        $formatStateMatrix = function (array $state) {
            $mat = [];
            for ($r = 0; $r < 4; $r++) {
                $row = [];
                for ($c = 0; $c < 4; $c++) {
                    $row[] = strtoupper(sprintf('%02x', $state[$r][$c] & 0xFF));
                }
                $mat[] = $row;
            }
            return $mat;
        };

        $stateToLinearHex = function (array $state) {
            $bytes = [];
            for ($c = 0; $c < 4; $c++) {
                for ($r = 0; $r < 4; $r++) {
                    $bytes[] = strtoupper(sprintf('%02x', $state[$r][$c] & 0xFF));
                }
            }
            return implode(' ', $bytes);
        };

        $bytesToStateColMajor = function (string $bytes16) {
            $st = [];
            $idx = 0;
            for ($c = 0; $c < 4; $c++) {
                for ($r = 0; $r < 4; $r++) {
                    $st[$r][$c] = isset($bytes16[$idx]) ? ord($bytes16[$idx]) : 0;
                    $idx++;
                }
            }
            return $st;
        };

        $roundKeys = [];
        for ($r = 0; $r <= $nr; $r++) {
            $rk = [];
            for ($row = 0; $row < 4; $row++) {
                for ($col = 0; $col < 4; $col++) {
                    $rk[$row][$col] = $aesEngine->w[$row][$r * 4 + $col] & 0xFF;
                }
            }
            $roundKeys[$r] = [
                'round' => $r,
                'matrix' => $formatStateMatrix($rk),
                'hex' => $stateToLinearHex($rk),
            ];
        }

        $plainInitState = $bytesToStateColMajor($plainBlock1);
        $cipherInitState = $bytesToStateColMajor($cipherBlock1);

        // A. Enkripsi Step-by-Step
        $encRounds = [];
        $st = $plainInitState;
        $aesEngine->pos_w = 0;
        $st = $aesEngine->AddRoundKey($st);
        $encRounds[] = [
            'round' => 0,
            'type' => 'initial',
            'title' => 'Round 0 (Initial AddRoundKey)',
            'round_key' => $roundKeys[0],
            'after_add_round_key' => $formatStateMatrix($st),
            'output_hex' => $stateToLinearHex($st),
        ];

        for ($r = 1; $r < $nr; $r++) {
            $afterSub = $aesEngine->SubByte($st);
            $afterShift = $aesEngine->ShiftRow($afterSub);
            $afterMix = $aesEngine->MixColumns($afterShift);
            $aesEngine->pos_w = $r * 4;
            $st = $aesEngine->AddRoundKey($afterMix);

            $encRounds[] = [
                'round' => $r,
                'type' => 'main',
                'title' => "Round {$r} (SubBytes → ShiftRows → MixColumns → AddRoundKey)",
                'subbytes' => $formatStateMatrix($afterSub),
                'shiftrows' => $formatStateMatrix($afterShift),
                'mixcolumns' => $formatStateMatrix($afterMix),
                'round_key' => $roundKeys[$r],
                'after_add_round_key' => $formatStateMatrix($st),
                'output_hex' => $stateToLinearHex($st),
            ];
        }

        $afterSub = $aesEngine->SubByte($st);
        $afterShift = $aesEngine->ShiftRow($afterSub);
        $aesEngine->pos_w = $nr * 4;
        $st = $aesEngine->AddRoundKey($afterShift);
        $encFinalHex = $stateToLinearHex($st);

        $encRounds[] = [
            'round' => $nr,
            'type' => 'final',
            'title' => "Round {$nr} / Final Round (SubBytes → ShiftRows → AddRoundKey, tanpa MixColumns)",
            'subbytes' => $formatStateMatrix($afterSub),
            'shiftrows' => $formatStateMatrix($afterShift),
            'round_key' => $roundKeys[$nr],
            'after_add_round_key' => $formatStateMatrix($st),
            'output_hex' => $encFinalHex,
        ];

        // B. Dekripsi Step-by-Step
        $decRounds = [];
        $dst = $cipherInitState;
        $aesEngine->pos_w = $nr * 4;
        $dst = $aesEngine->AddRoundKey($dst);
        $decRounds[] = [
            'round' => 0,
            'type' => 'initial',
            'title' => "Round 0 Inverse (Initial AddRoundKey dengan Round Key K{$nr})",
            'round_key_index' => $nr,
            'round_key' => $roundKeys[$nr],
            'after_add_round_key' => $formatStateMatrix($dst),
            'output_hex' => $stateToLinearHex($dst),
        ];

        for ($r = 1; $r < $nr; $r++) {
            $rkIdx = $nr - $r;
            $afterInvShift = $aesEngine->InvShiftRow($dst);
            $afterInvSub = $aesEngine->InvSubByte($afterInvShift);
            $aesEngine->pos_w = $rkIdx * 4;
            $afterAddKey = $aesEngine->AddRoundKey($afterInvSub);
            $dst = $aesEngine->InvMixColumns($afterAddKey);

            $decRounds[] = [
                'round' => $r,
                'type' => 'main',
                'title' => "Putaran Balik {$r} (InvShiftRows → InvSubBytes → AddRoundKey K{$rkIdx} → InvMixColumns)",
                'round_key_index' => $rkIdx,
                'inv_shiftrows' => $formatStateMatrix($afterInvShift),
                'inv_subbytes' => $formatStateMatrix($afterInvSub),
                'round_key' => $roundKeys[$rkIdx],
                'after_add_round_key' => $formatStateMatrix($afterAddKey),
                'inv_mixcolumns' => $formatStateMatrix($dst),
                'output_hex' => $stateToLinearHex($dst),
            ];
        }

        $afterInvShift = $aesEngine->InvShiftRow($dst);
        $afterInvSub = $aesEngine->InvSubByte($afterInvShift);
        $aesEngine->pos_w = 0;
        $dst = $aesEngine->AddRoundKey($afterInvSub);
        $decFinalHex = $stateToLinearHex($dst);

        $decRounds[] = [
            'round' => $nr,
            'type' => 'final',
            'title' => "Putaran Balik {$nr} / Final (InvShiftRows → InvSubBytes → AddRoundKey K0)",
            'round_key_index' => 0,
            'inv_shiftrows' => $formatStateMatrix($afterInvShift),
            'inv_subbytes' => $formatStateMatrix($afterInvSub),
            'round_key' => $roundKeys[0],
            'after_add_round_key' => $formatStateMatrix($dst),
            'output_hex' => $decFinalHex,
        ];

        return [
            'algo' => $algoLabel,
            'rounds' => $nr,
            'hash_name' => $hashName,
            'digest_hash' => $digestHash,
            'raw_password' => $password,
            'plain_matrix' => $formatStateMatrix($plainInitState),
            'plain_raw_hex' => $stateToLinearHex($plainInitState),
            'plain_text_ascii' => preg_replace('/[^\x20-\x7E]/', '.', $plainBlock1),
            'cipher_matrix' => $formatStateMatrix($cipherInitState),
            'cipher_raw_hex' => $stateToLinearHex($cipherInitState),
            'key_matrix' => $roundKeys[0]['matrix'],
            'round_keys' => $roundKeys,
            'encrypt_rounds' => $encRounds,
            'decrypt_rounds' => $decRounds,
            'encrypt_verified' => ($encFinalHex === $stateToLinearHex($cipherInitState)),
            'decrypt_verified' => ($decFinalHex === $stateToLinearHex($plainInitState)),
        ];
    }

    /**
     * Download Berkas Hasil Enkripsi (.rda) atau Hasil Dekripsi Pengujian
     */
    public function download_pengujian_file($id, $type, $algo)
    {
        $this->checkPengujianTable();
        $record = \App\Models\PengujianKriptografiModel::findOrFail($id);
        $stateData = json_decode($record->sample_state_data, true);

        if (!$stateData) {
            return back()->with('error', 'Metadata berkas pengujian tidak ditemukan.');
        }

        $bits = str_contains(strtolower($algo), '128') ? '128' : '256';
        $algoTag = 'AES' . $bits;
        $fileKey = ($type === 'cipher') ? "cipher{$bits}_file" : "plain{$bits}_file";
        if (!isset($stateData[$fileKey]) || !file_exists($stateData[$fileKey])) {
            return back()->with('error', 'File pengujian fisik tidak ditemukan atau sudah dibersihkan.');
        }

        $filePath = $stateData[$fileKey];
        $originalName = $record->nama_file;
        if ($type === 'cipher') {
            $downloadFilename = pathinfo($originalName, PATHINFO_FILENAME) . '_' . $algoTag . '.rda';
            return response()->download($filePath, $downloadFilename, [
                'Content-Type' => 'application/octet-stream',
            ]);
        } else {
            $downloadFilename = pathinfo($originalName, PATHINFO_FILENAME) . '_HASIL_DEKRIPSI_' . $algoTag . '.' . pathinfo($originalName, PATHINFO_EXTENSION);
            return response()->download($filePath, $downloadFilename);
        }
    }

    /**
     * Upload / Lengkapi Dokumen Identitas (KTP/KTM) & Dokumen Bukti Kejadian dari Halaman Detail Laporan
     */
    public function upload_dokumen(Request $request, $kode)
    {
        $laporan = Laporan::where('kode_laporan', $kode)->firstOrFail();

        if (Auth::user()->level === 'pelapor') {
            $ownerEmail = '';
            try {
                $ownerEmail = strtolower(trim(Crypt::decryptString($laporan->email)));
            } catch (\Exception $e) {
                $ownerEmail = strtolower(trim((string) $laporan->email));
            }
            $isOwner = ($laporan->user_id && (int) $laporan->user_id === (int) Auth::id())
                || ($ownerEmail !== '' && $ownerEmail === strtolower(trim(Auth::user()->email)));

            if (!$isOwner) {
                return back()->with('error', 'Anda tidak memiliki izin untuk mengunggah dokumen pada laporan ini.');
            }
        }

        $request->validate([
            'upload_identitas' => 'nullable|file|mimes:png,jpeg,jpg,pdf,zip|max:5120',
            'upload_bukti' => 'nullable|file|mimes:png,jpeg,jpg,pdf,zip|max:5120',
        ], [
            'upload_identitas.mimes' => 'Format Dokumen Identitas harus PNG, JPG, JPEG, PDF, atau ZIP.',
            'upload_identitas.max' => 'Ukuran Dokumen Identitas maksimal 5 MB.',
            'upload_bukti.mimes' => 'Format Dokumen Bukti Kejadian harus PNG, JPG, JPEG, PDF, atau ZIP.',
            'upload_bukti.max' => 'Ukuran Dokumen Bukti Kejadian maksimal 5 MB.',
        ]);

        if (!$request->hasFile('upload_identitas') && !$request->hasFile('upload_bukti')) {
            return back()->with('error', 'Pilih minimal satu dokumen (Identitas atau Bukti Kejadian) untuk diunggah.');
        }

        $pengaturan = PengaturanModel::orderby('id', 'DESC')->first();
        $sistemAlgo = $pengaturan->aes_algorithm ?? 'AES-128';
        $hasExistingDoc = !empty($laporan->upload_identitas) || !empty($laporan->upload_bukti);
        $aesAlgo = $hasExistingDoc && !empty($laporan->aes_algorithm) ? $laporan->aes_algorithm : $sistemAlgo;

        $passwordFile = !empty($laporan->password_file) ? $laporan->password_file : 'CRS2026';

        if ($aesAlgo === 'AES-256') {
            $aesKey = hash('sha256', $passwordFile, true);
            $aesEngine = new \App\Helpers\AES256($aesKey);
        } else {
            $aesKey = substr(md5($passwordFile), 0, 16);
            $aesEngine = new \App\Helpers\AES($aesKey);
        }

        $folderIdentitas = 'uploads/identitas/';
        $folderBukti = 'uploads/bukti/';
        $totalEnkripsiTime = is_numeric($laporan->waktu_enkripsi) ? (float) $laporan->waktu_enkripsi : 0;
        $totalFileSizeBytes = 0;

        ini_set('max_execution_time', -1);
        ini_set('memory_limit', -1);

        if ($request->hasFile('upload_identitas')) {
            $file = $request->file('upload_identitas');
            $fileName = now()->timestamp . '-' . $file->getClientOriginalName();
            $sourcePath = $file->getPathname();
            $fileSize = filesize($sourcePath);
            $totalFileSizeBytes += $fileSize;

            $startTime = microtime(true);
            $mod = $fileSize % 16;
            $banyak = ($mod == 0) ? ($fileSize / 16) : ((($fileSize - $mod) / 16) + 1);

            $destinationDir = public_path($folderIdentitas);
            if (!file_exists($destinationDir)) {
                mkdir($destinationDir, 0777, true);
            }

            $fileSource = fopen($sourcePath, 'rb');
            $fileOutput = fopen(public_path($folderIdentitas . $fileName), 'wb');
            for ($bawah = 0; $bawah < $banyak; $bawah++) {
                $data = fread($fileSource, 16);
                fwrite($fileOutput, $aesEngine->encrypt($data));
            }
            fclose($fileSource);
            fclose($fileOutput);
            $totalEnkripsiTime += (microtime(true) - $startTime);

            $laporan->upload_identitas = Crypt::encryptString($folderIdentitas . $fileName);
        }

        if ($request->hasFile('upload_bukti')) {
            $file = $request->file('upload_bukti');
            $fileName = now()->timestamp . '-' . $file->getClientOriginalName();
            $sourcePath = $file->getPathname();
            $fileSize = filesize($sourcePath);
            $totalFileSizeBytes += $fileSize;

            $startTime = microtime(true);
            $mod = $fileSize % 16;
            $banyak = ($mod == 0) ? ($fileSize / 16) : ((($fileSize - $mod) / 16) + 1);

            $destinationDir = public_path($folderBukti);
            if (!file_exists($destinationDir)) {
                mkdir($destinationDir, 0777, true);
            }

            $fileSource = fopen($sourcePath, 'rb');
            $fileOutput = fopen(public_path($folderBukti . $fileName), 'wb');
            for ($bawah = 0; $bawah < $banyak; $bawah++) {
                $data = fread($fileSource, 16);
                fwrite($fileOutput, $aesEngine->encrypt($data));
            }
            fclose($fileSource);
            fclose($fileOutput);
            $totalEnkripsiTime += (microtime(true) - $startTime);

            $laporan->upload_bukti = Crypt::encryptString($folderBukti . $fileName);
        }

        $laporan->aes_algorithm = $aesAlgo;
        $laporan->waktu_enkripsi = number_format($totalEnkripsiTime, 3);
        $existingMB = is_numeric($laporan->ukuran_file) ? (float) $laporan->ukuran_file : 0;
        $laporan->ukuran_file = number_format($existingMB + ($totalFileSizeBytes / 1048576), 2);
        $laporan->save();

        return back()->with('success', 'Dokumen berhasil diunggah dan dienkripsi dengan ' . $aesAlgo . '.');
    }
}
