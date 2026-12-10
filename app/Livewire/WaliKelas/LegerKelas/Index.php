<?php

namespace App\Livewire\WaliKelas\LegerKelas;

use App\Concerns\SelectsHomeroomClass;
use App\Exports\LegerKelasExport;
use App\Models\Nilai;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use SelectsHomeroomClass;

    public $semesterId;

    public $kelas;

    public $semester;

    public $mataPelajarans = [];

    public $legerData = [];

    public $averages = [];

    public $rankings = [];

    public function mount(): void
    {
        $this->initializeKelasWali();
        $this->loadLegerData();
    }

    public function updatedTahunAjaranId(): void
    {
        $this->pilihKelasWaliPertama();
        $this->loadLegerData();
    }

    public function updatedKelasId(): void
    {
        $this->pilihSemesterKelasWali();
        $this->loadLegerData();
    }

    public function loadLegerData()
    {
        $this->kelas = $this->kelasWali();
        $this->semester = $this->kelas && $this->semesterId
            ? Semester::where('tahun_ajaran_id', $this->kelas->tahun_ajaran_id)->findOrFail($this->semesterId)
            : null;
        if (! $this->kelas || ! $this->semesterId) {
            $this->legerData = [];
            $this->mataPelajarans = [];
            $this->averages = [];
            $this->rankings = [];

            return;
        }

        // Get all mata pelajaran taught in this class (by tingkat)
        // Reset averages and rankings to prevent leaking data from previous class selection
        $this->averages = [];
        $this->rankings = [];

        $this->mataPelajarans = \App\Models\MataPelajaran::where('sekolah_id', $this->kelas->tahunAjaran->sekolah_id)
            ->where(function ($query): void {
                $query->whereIn('id', DB::table('guru_mata_pelajaran')
                    ->where('tingkat', $this->kelas->tingkat)->where('kategori', $this->kelas->kategori)
                    ->where('semester_id', $this->semesterId)->select('mata_pelajaran_id'))
                    ->orWhereIn('id', Nilai::where('kelas_id', $this->kelas->id)->where('semester_id', $this->semesterId)->select('mata_pelajaran_id'));
            })->orderBy('nama')->get();

        // Get all students in this class
        $siswas = DB::table('kelas_siswa')
            ->join('siswas_rapor', 'kelas_siswa.siswa_id', '=', 'siswas_rapor.id')
            ->where('kelas_siswa.kelas_id', $this->kelas->id)
            ->where('siswas_rapor.sekolah_id', auth()->user()->sekolah_id)
            ->where('siswas_rapor.kategori', $this->kelas->kategori)
            ->whereNull('siswas_rapor.deleted_at')
            ->select('siswas_rapor.*', 'kelas_siswa.nomor_absen')
            ->orderBy('siswas_rapor.nama')
            ->get();

        // Get all nilais for this class and semester
        $nilais = Nilai::where('kelas_id', $this->kelas->id)
            ->where('semester_id', $this->semesterId)
            ->get()
            ->groupBy('siswa_id');

        // Build leger data structure
        $this->legerData = [];
        foreach ($siswas as $siswa) {
            $siswaData = [
                'id' => $siswa->id,
                'nomor_absen' => $siswa->nomor_absen,
                'nama' => $siswa->nama,
                'nama_arabic' => $siswa->nama_arabic,
                'grades' => [],
            ];

            $totalNilai = 0;
            $countNilai = 0;

            foreach ($this->mataPelajarans as $mapel) {
                $nilai = $nilais->get($siswa->id)?->firstWhere('mata_pelajaran_id', $mapel->id);
                $nilaiPengetahuan = $nilai->nilai_pengetahuan ?? null;

                $siswaData['grades'][$mapel->id] = $nilaiPengetahuan;

                // Calculate average (only count non-empty grades)
                if ($nilaiPengetahuan !== null && $nilaiPengetahuan > 0) {
                    $totalNilai += $nilaiPengetahuan;
                    $countNilai++;
                }
            }

            // Store total and calculate average
            $siswaData['total'] = $totalNilai;
            $siswaData['average'] = $countNilai > 0 ? round($totalNilai / $countNilai, 2) : 0;
            $this->averages[$siswa->id] = $siswaData['average'];

            $this->legerData[] = $siswaData;
        }

        // Calculate rankings
        $this->calculateRankings();
    }

    public function calculateRankings()
    {
        // Sort averages in descending order
        $sortedAverages = $this->averages;
        arsort($sortedAverages);

        $rank = 1;
        $previousAverage = null;
        $sameRankCount = 0;

        foreach ($sortedAverages as $siswaId => $average) {
            if ($average == 0) {
                // Students with 0 average don't get ranked
                $this->rankings[$siswaId] = '-';

                continue;
            }

            if ($previousAverage !== null && $average < $previousAverage) {
                $rank += $sameRankCount;
                $sameRankCount = 1;
            } else {
                $sameRankCount++;
            }

            $this->rankings[$siswaId] = $rank;
            $previousAverage = $average;
        }

        // Update leger data with rankings
        foreach ($this->legerData as &$siswa) {
            $siswa['ranking'] = $this->rankings[$siswa['id']] ?? '-';
        }
    }

    public function updatedSemesterId()
    {
        $this->loadLegerData();
    }

    public function export()
    {
        $this->loadLegerData();
        if (! $this->kelas || ! $this->semesterId) {
            session()->flash('error', 'Data tidak lengkap untuk export.');

            return;
        }

        $fileName = 'Leger_Kelas_'.str_replace(' ', '_', $this->kelas->nama).'_'.
                    str_replace('/', '-', $this->semester->nama).'_'.
                    date('Y-m-d').'.xlsx';

        return Excel::download(
            new LegerKelasExport(
                $this->kelas,
                $this->semester,
                $this->mataPelajarans,
                $this->legerData
            ),
            $fileName
        );
    }

    public function render()
    {
        $this->kelas = $this->kelasWali();
        $semesters = Semester::where('tahun_ajaran_id', $this->kelas?->tahun_ajaran_id)->orderBy('nama')->get();

        return view('livewire.wali-kelas.leger-kelas.index', [
            ...$this->filterKelasWali(),
            'semesters' => $semesters,
        ])->layout('layouts.app', ['title' => 'Leger Kelas']);
    }
}
