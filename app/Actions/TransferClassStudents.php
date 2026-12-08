<?php

namespace App\Actions;

use App\Models\KelasRapor;
use App\Models\KenaikanKelas;
use App\Models\Nilai;
use App\Models\Semester;
use App\Models\SiswaRapor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TransferClassStudents
{
    /** @param list<int|string> $siswaIds */
    public function handle(int $kelasAsalId, int $kelasTujuanId, array $siswaIds): int
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        Validator::make(['selectedSiswaIds' => $siswaIds], [
            'selectedSiswaIds' => 'required|array|min:1|max:1000',
            'selectedSiswaIds.*' => 'required|integer|distinct',
        ])->validate();

        return DB::transaction(function () use ($kelasAsalId, $kelasTujuanId, $siswaIds): int {
            $asal = KelasRapor::whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))->findOrFail($kelasAsalId);
            $tujuan = KelasRapor::whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))->findOrFail($kelasTujuanId);
            if ($asal->id === $tujuan->id || $asal->tahun_ajaran_id !== $tujuan->tahun_ajaran_id
                || $asal->kategori !== $tujuan->kategori || $asal->tingkat !== $tujuan->tingkat) {
                throw ValidationException::withMessages(['kelasPindahId' => 'Pilih kelas lain dengan tahun ajaran, tingkat, dan kategori yang sama. Untuk naik tingkat gunakan Kenaikan Kelas.']);
            }
            $ids = array_map('intval', $siswaIds);
            sort($ids);
            $siswas = SiswaRapor::where('sekolah_id', auth()->user()->sekolah_id)->where('kategori', $asal->kategori)
                ->whereHas('kelas', fn ($query) => $query->where('kelas_rapor.id', $asal->id))
                ->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($siswas->count() !== count($ids) || $siswas->contains(fn ($siswa) => $siswa->status !== 'Aktif')) {
                throw ValidationException::withMessages(['selectedSiswaIds' => 'Pilih siswa aktif yang masih terdaftar di kelas asal.']);
            }
            if (KenaikanKelas::whereIn('siswa_id', $ids)
                ->whereIn('semester_id', Semester::where('tahun_ajaran_id', $asal->tahun_ajaran_id)->select('id'))->exists()) {
                throw ValidationException::withMessages(['selectedSiswaIds' => 'Ada siswa yang sudah memiliki keputusan kenaikan pada tahun ini. Periksa keputusan tersebut sebelum pindah kelas.']);
            }
            foreach ($siswas as $siswa) {
                DB::table('kelas_siswa')->where('kelas_id', $asal->id)->where('siswa_id', $siswa->id)->delete();
                app(EnrollStudentInClass::class)->handle($siswa->id, $tujuan->id);
            }
            Nilai::whereIn('siswa_id', $ids)->where('kelas_id', $asal->id)
                ->whereIn('semester_id', Semester::where('tahun_ajaran_id', $asal->tahun_ajaran_id)->select('id'))
                ->update(['kelas_id' => $tujuan->id]);

            return $siswas->count();
        });
    }
}
