<?php

namespace App\Livewire\Guru\InputNilai;

use App\Models\GuruRapor;
use App\Models\KelasRapor;
use App\Models\Semester;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Index extends Component
{
    public $tahunAjaranId;

    public $semesterId;

    protected $queryString = ['tahunAjaranId', 'semesterId'];

    public function mount(): void
    {
        if (! request()->has('tahunAjaranId')) {
            $this->tahunAjaranId = TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)
                ->where('is_active', true)->orderByDesc('tanggal_mulai')->value('id');
        }
        if (! request()->has('semesterId')) {
            $this->pilihSemester();
        }
    }

    protected function pilihSemester(): void
    {
        $this->semesterId = Semester::where('tahun_ajaran_id', $this->tahunAjaranId)
            ->whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))
            ->orderByDesc('is_active')->orderByDesc('tanggal_mulai')->orderByDesc('id')->value('id');
    }

    public function updatedTahunAjaranId(): void
    {
        $this->pilihSemester();
    }

    public function render()
    {
        $tahun = $this->tahunAjaranId ? TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)->findOrFail($this->tahunAjaranId) : null;
        $semesters = Semester::where('tahun_ajaran_id', $tahun?->id)->orderBy('tanggal_mulai')->get();
        $semester = $this->semesterId ? Semester::where('tahun_ajaran_id', $tahun?->id)->findOrFail($this->semesterId) : null;
        $filters = [
            'tahunAjarans' => TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)->orderByDesc('tanggal_mulai')->get(),
            'semesters' => $semesters,
            'canEdit' => (bool) ($tahun?->is_active && $semester?->is_active),
        ];
        $guru = GuruRapor::where('user_id', auth()->id())->where('sekolah_id', auth()->user()->sekolah_id)->first();

        if (! $guru) {
            return view('livewire.guru.input-nilai.index', [
                ...$filters,
                'assignments' => collect([]),
            ])->layout('layouts.app', ['title' => 'Input Nilai']);
        }

        // Get assignments from guru_mata_pelajaran pivot table (now by tingkat)
        $assignments = DB::table('guru_mata_pelajaran')
            ->join('mata_pelajarans', 'guru_mata_pelajaran.mata_pelajaran_id', '=', 'mata_pelajarans.id')
            ->where('guru_mata_pelajaran.guru_id', $guru->id)
            ->where('guru_mata_pelajaran.semester_id', $semester?->id)
            ->where('mata_pelajarans.sekolah_id', auth()->user()->sekolah_id)
            ->select(
                'guru_mata_pelajaran.id as assignment_id',
                'mata_pelajarans.id as mata_pelajaran_id',
                'mata_pelajarans.nama as mata_pelajaran_nama',
                'guru_mata_pelajaran.tingkat',
                'guru_mata_pelajaran.kategori'
            )
            ->get();

        // Group assignments by tingkat and mapel, then expand to all classes in that tingkat
        $expandedAssignments = collect([]);

        foreach ($assignments as $assignment) {
            // Match classes within the selected academic year.
            $kelasList = KelasRapor::where('tingkat', $assignment->tingkat)
                ->where('kategori', $assignment->kategori)
                ->where('tahun_ajaran_id', $tahun?->id)
                ->whereHas('tahunAjaran', function ($q) {
                    $q->where('sekolah_id', auth()->user()->sekolah_id);
                })
                ->orderBy('nama')
                ->get();

            foreach ($kelasList as $kelas) {
                $expandedAssignments->push((object) [
                    'assignment_id' => $assignment->assignment_id,
                    'mata_pelajaran_id' => $assignment->mata_pelajaran_id,
                    'mata_pelajaran_nama' => $assignment->mata_pelajaran_nama,
                    'kelas_id' => $kelas->id,
                    'kelas_nama' => $kelas->nama.' ('.$kelas->kategori.')',
                    'kelas_tingkat' => $kelas->tingkat,
                ]);
            }
        }

        return view('livewire.guru.input-nilai.index', [
            ...$filters,
            'assignments' => $expandedAssignments,
        ])->layout('layouts.app', ['title' => 'Input Nilai']);
    }
}
