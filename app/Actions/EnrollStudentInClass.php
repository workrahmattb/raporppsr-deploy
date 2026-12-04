<?php

namespace App\Actions;

use App\Models\KelasRapor;
use App\Models\SiswaRapor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollStudentInClass
{
    public function handle(int $siswaId, int $kelasId): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        DB::transaction(function () use ($siswaId, $kelasId): void {
            $kelas = KelasRapor::whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))
                ->findOrFail($kelasId);
            $siswa = SiswaRapor::where('sekolah_id', auth()->user()->sekolah_id)
                ->where('kategori', $kelas->kategori)->lockForUpdate()->findOrFail($siswaId);

            if ($siswa->status !== 'Aktif') {
                throw ValidationException::withMessages(['siswaId' => 'Hanya siswa aktif yang dapat dimasukkan ke kelas.']);
            }

            $exists = DB::table('kelas_siswa')->join('kelas_rapor', 'kelas_rapor.id', '=', 'kelas_siswa.kelas_id')
                ->where('kelas_siswa.siswa_id', $siswa->id)
                ->where('kelas_rapor.tahun_ajaran_id', $kelas->tahun_ajaran_id)->exists();

            if ($exists) {
                throw ValidationException::withMessages(['siswaId' => 'Siswa sudah terdaftar di kelas pada tahun ajaran ini.']);
            }

            $kelas->siswas()->attach($siswa->id, ['nomor_absen' => null]);
        });
    }
}
