<?php

namespace App\Actions;

use App\Models\GuruMataPelajaran;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CopyTeacherAssignments
{
    /** @return array{copied:int, skipped:int} */
    public function handle(int $sourceId, int $targetId, string $kategori): array
    {
        abort_unless(auth()->user()?->isAdmin() && auth()->user()->dapatMengaksesKategori($kategori), 403);

        return DB::transaction(function () use ($sourceId, $targetId, $kategori): array {
            $source = Semester::whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))->findOrFail($sourceId);
            $target = Semester::whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))->lockForUpdate()->findOrFail($targetId);
            if ($source->tanggal_mulai >= $target->tanggal_mulai || $source->id === $target->id) {
                throw ValidationException::withMessages(['sourceSemesterId' => 'Pilih semester sumber sebelum periode tujuan.']);
            }
            $rows = GuruMataPelajaran::forAdmin()->where('semester_id', $sourceId)->where('kategori', $kategori)->get();
            $copied = 0;
            foreach ($rows as $row) {
                $copied += DB::table('guru_mata_pelajaran')->insertOrIgnore([
                    'guru_id' => $row->guru_id, 'mata_pelajaran_id' => $row->mata_pelajaran_id,
                    'tingkat' => $row->tingkat, 'kategori' => $row->kategori, 'semester_id' => $targetId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return ['copied' => $copied, 'skipped' => $rows->count() - $copied];
        });
    }
}
