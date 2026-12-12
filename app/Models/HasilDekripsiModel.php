<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class HasilDekripsiModel extends Model
{
    protected $table = 'hasil_dekripsi_dokumen';

    protected $fillable = [
        'model_type',
        'model_id',
        'doc_type',
        'nama_file_rda',
        'ukuran_file_rda',
        'nama_file_original',
        'ukuran_file_original',
        'waktu_dekripsi',
        'aes_algorithm',
    ];

    public static function ensureTableExists(): void
    {
        if (!Schema::hasTable('hasil_dekripsi_dokumen')) {
            Schema::create('hasil_dekripsi_dokumen', function (Blueprint $table) {
                $table->id();
                $table->string('model_type', 30);
                $table->string('model_id', 100);
                $table->string('doc_type', 50);
                $table->string('nama_file_rda')->nullable();
                $table->string('ukuran_file_rda', 100)->nullable();
                $table->string('nama_file_original')->nullable();
                $table->string('ukuran_file_original', 100)->nullable();
                $table->string('waktu_dekripsi', 50)->nullable();
                $table->string('aes_algorithm', 30)->nullable();
                $table->timestamps();
                $table->unique(['model_type', 'model_id', 'doc_type'], 'hasil_dekripsi_unique');
            });
        }
    }
}
