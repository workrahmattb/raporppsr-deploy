<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('guru_mata_pelajaran', 'semester_id')) {
            Schema::table('guru_mata_pelajaran', function (Blueprint $table): void {
                $table->foreignId('semester_id')->nullable()->constrained('semesters')->restrictOnDelete();
            });
        }
        $indexes = array_column(Schema::getIndexes('guru_mata_pelajaran'), 'name');
        if (! in_array('guru_mapel_periode_unique', $indexes, true)) {
            Schema::table('guru_mata_pelajaran', function (Blueprint $table): void {
                $table->unique(['guru_id', 'mata_pelajaran_id', 'tingkat', 'kategori', 'semester_id'], 'guru_mapel_periode_unique');
            });
        }
        if (in_array('guru_mapel_tingkat_kategori_unique', $indexes, true)) {
            Schema::table('guru_mata_pelajaran', fn (Blueprint $table) => $table->dropUnique('guru_mapel_tingkat_kategori_unique'));
        }

        DB::transaction(function (): void {
            DB::table('guru_mata_pelajaran')->whereNull('semester_id')->orderBy('id')->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $guru = DB::table('gurus_rapor')->find($row->guru_id);
                    $mapel = DB::table('mata_pelajarans')->find($row->mata_pelajaran_id);
                    if (! $guru || ! $mapel || $guru->sekolah_id !== $mapel->sekolah_id) {
                        continue;
                    }
                    $periods = DB::table('semesters')->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'semesters.tahun_ajaran_id')
                        ->where('tahun_ajarans.sekolah_id', $guru->sekolah_id)->where('tahun_ajarans.is_active', true)
                        ->where('semesters.is_active', true)->pluck('semesters.id');
                    $evidence = DB::table('nilais')->join('kelas_rapor', 'kelas_rapor.id', '=', 'nilais.kelas_id')
                        ->join('semesters', 'semesters.id', '=', 'nilais.semester_id')
                        ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'semesters.tahun_ajaran_id')
                        ->whereColumn('kelas_rapor.tahun_ajaran_id', 'semesters.tahun_ajaran_id')
                        ->where('tahun_ajarans.sekolah_id', $guru->sekolah_id)
                        ->where('nilais.guru_id', $row->guru_id)->where('nilais.mata_pelajaran_id', $row->mata_pelajaran_id)
                        ->where('kelas_rapor.tingkat', $row->tingkat)->where('kelas_rapor.kategori', $row->kategori)
                        ->distinct()->pluck('semesters.id');
                    foreach ($periods->merge($evidence)->unique() as $semesterId) {
                        $this->insertAssignment($row->guru_id, $row->mata_pelajaran_id, $row->tingkat, $row->kategori, $semesterId);
                    }
                }
            });

            $history = DB::table('nilais')->join('kelas_rapor', 'kelas_rapor.id', '=', 'nilais.kelas_id')
                ->join('semesters', 'semesters.id', '=', 'nilais.semester_id')
                ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'semesters.tahun_ajaran_id')
                ->join('gurus_rapor', 'gurus_rapor.id', '=', 'nilais.guru_id')
                ->join('mata_pelajarans', 'mata_pelajarans.id', '=', 'nilais.mata_pelajaran_id')
                ->whereColumn('kelas_rapor.tahun_ajaran_id', 'semesters.tahun_ajaran_id')
                ->whereColumn('gurus_rapor.sekolah_id', 'tahun_ajarans.sekolah_id')
                ->whereColumn('mata_pelajarans.sekolah_id', 'tahun_ajarans.sekolah_id')
                ->select('nilais.guru_id', 'nilais.mata_pelajaran_id', 'kelas_rapor.tingkat', 'kelas_rapor.kategori', 'nilais.semester_id')->distinct();
            foreach ($history->cursor() as $row) {
                $this->insertAssignment($row->guru_id, $row->mata_pelajaran_id, $row->tingkat, $row->kategori, $row->semester_id);
            }
        });
    }

    private function insertAssignment(int $guruId, int $mapelId, string $tingkat, string $kategori, int $semesterId): void
    {
        DB::table('guru_mata_pelajaran')->insertOrIgnore([
            'guru_id' => $guruId, 'mata_pelajaran_id' => $mapelId, 'tingkat' => $tingkat,
            'kategori' => $kategori, 'semester_id' => $semesterId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi periode penugasan mempertahankan arsip lama. Gunakan forward fix; rollback akan menghilangkan riwayat periode.');
    }
};
