<?php

namespace App\Actions;

use App\Models\GuruMataPelajaran;
use App\Models\GuruRapor;
use App\Models\MataPelajaran;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveTeacherAssignment
{
    /** @param array{guru_id:int|string, mata_pelajaran_id:int|string, tingkat:string, kategori:string, semester_id:int|string} $data */
    public function handle(array $data, ?int $id = null): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        abort_unless(auth()->user()->dapatMengaksesKategori($data['kategori']), 403);
        DB::transaction(function () use ($data, $id): void {
            $original = $id ? GuruMataPelajaran::forAdmin()->findOrFail($id) : null;
            $periodIds = array_values(array_unique(array_filter([(int) $data['semester_id'], $original?->semester_id])));
            sort($periodIds);
            $periods = Semester::whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))
                ->whereIn('id', $periodIds)->orderBy('id')->lockForUpdate()->get();
            abort_unless($periods->count() === count($periodIds), 404);
            GuruRapor::where('sekolah_id', auth()->user()->sekolah_id)->findOrFail($data['guru_id']);
            MataPelajaran::where('sekolah_id', auth()->user()->sekolah_id)->findOrFail($data['mata_pelajaran_id']);
            $existing = $id ? GuruMataPelajaran::forAdmin()->lockForUpdate()->findOrFail($id) : null;
            if ($existing && $existing->semester_id != $original->semester_id) {
                throw ValidationException::withMessages(['semesterId' => 'Penugasan telah berubah. Muat ulang halaman sebelum menyimpan.']);
            }
            if ($existing && $existing->hasRecordedGrades() && collect($data)->contains(fn ($value, $key) => (string) $existing->$key !== (string) $value)) {
                throw ValidationException::withMessages(['semesterId' => 'Penugasan ini sudah memiliki nilai. Pertahankan riwayat dan buat/salin penugasan untuk periode lain.']);
            }
            $duplicate = GuruMataPelajaran::where($data)->when($id, fn ($query) => $query->where('id', '!=', $id))->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['semesterId' => 'Penugasan dengan kombinasi yang sama sudah ada pada semester ini.']);
            }
            if ($existing) {
                $existing->update($data);
            } else {
                GuruMataPelajaran::create($data);
            }
        });
    }
}
