<?php

namespace App\Actions;

use App\Models\KelasRapor;
use App\Models\KenaikanKelas;
use App\Models\Semester;
use App\Models\SiswaRapor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PromoteClassStudents
{
    /** @param list<int|string> $siswaIds */
    public function handle(int $kelasAsalId, int $semesterId, string $keputusan, ?int $kelasTujuanId, array $siswaIds): int
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        Validator::make(compact('keputusan', 'siswaIds'), [
            'keputusan' => 'required|in:Naik,Tinggal,Lulus',
            'siswaIds' => 'required|array|min:1|max:500',
            'siswaIds.*' => 'required|integer|distinct',
        ])->validate();

        return DB::transaction(function () use ($kelasAsalId, $semesterId, $keputusan, $kelasTujuanId, $siswaIds): int {
            $asal = KelasRapor::with('tahunAjaran')
                ->whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))
                ->findOrFail($kelasAsalId);
            Semester::where('tahun_ajaran_id', $asal->tahun_ajaran_id)->where('nama', 'Genap')->findOrFail($semesterId);
            $tingkat = $this->tingkatAngka($asal->tingkat);
            if ($tingkat === 0) {
                throw ValidationException::withMessages(['keputusan' => 'Tingkat kelas asal belum valid. Periksa data kelas terlebih dahulu.']);
            }
            $tujuan = null;

            if ($keputusan === 'Lulus') {
                if (! in_array($tingkat, [6, 9, 12], true)) {
                    throw ValidationException::withMessages(['keputusan' => 'Kelulusan hanya untuk kelas akhir VI, IX, atau XII.']);
                }
            } else {
                $tujuan = KelasRapor::with('tahunAjaran')->where('kategori', $asal->kategori)
                    ->whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))
                    ->findOrFail($kelasTujuanId);
                $expected = $keputusan === 'Naik' ? $tingkat + 1 : $tingkat;
                if ($tujuan->tahunAjaran->tanggal_mulai <= $asal->tahunAjaran->tanggal_mulai
                    || $this->tingkatAngka($tujuan->tingkat) !== $expected) {
                    throw ValidationException::withMessages(['kelasTujuanId' => 'Pilih kelas pada tahun ajaran setelah kelas asal dengan tingkat yang sesuai keputusan.']);
                }
            }

            $ids = array_map('intval', $siswaIds);
            sort($ids);
            $siswas = SiswaRapor::where('sekolah_id', auth()->user()->sekolah_id)->where('kategori', $asal->kategori)
                ->whereHas('kelas', fn ($query) => $query->where('kelas_rapor.id', $asal->id))
                ->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($siswas->count() !== count($ids)) {
                throw ValidationException::withMessages(['siswaIds' => 'Pilihan siswa tidak sesuai anggota kelas asal atau akses Anda.']);
            }

            foreach ($siswas as $siswa) {
                if ($siswa->status !== 'Aktif' || KenaikanKelas::where('siswa_id', $siswa->id)->where('semester_id', $semesterId)->exists()) {
                    throw ValidationException::withMessages(['siswaIds' => $siswa->nama.' tidak aktif atau sudah memiliki keputusan pada semester ini. Tidak ada perubahan yang disimpan.']);
                }
                if ($keputusan === 'Lulus') {
                    if ($siswa->kelas()->whereHas('tahunAjaran', fn ($query) => $query->where('tanggal_mulai', '>', $asal->tahunAjaran->tanggal_mulai))->exists()) {
                        throw ValidationException::withMessages(['siswaIds' => $siswa->nama.' sudah memiliki kelas pada tahun berikutnya. Periksa penempatannya sebelum kelulusan.']);
                    }
                    $siswa->update(['status' => 'Lulus']);
                } else {
                    app(EnrollStudentInClass::class)->handle($siswa->id, $tujuan->id);
                }
                KenaikanKelas::create([
                    'siswa_id' => $siswa->id,
                    'semester_id' => $semesterId,
                    'keputusan' => $keputusan,
                    'naik_ke_kelas' => $tujuan?->nama,
                    'kelas_asal_id' => $asal->id,
                    'kelas_tujuan_id' => $tujuan?->id,
                ]);
            }

            return $siswas->count();
        });
    }

    public function tingkatAngka(string $tingkat): int
    {
        return array_search($tingkat, [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'], true) ?: 0;
    }
}
