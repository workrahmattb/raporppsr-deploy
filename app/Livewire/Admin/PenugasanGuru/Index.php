<?php

namespace App\Livewire\Admin\PenugasanGuru;

use App\Actions\CopyTeacherAssignments;
use App\Concerns\SelectsAssignmentPeriod;
use App\Models\GuruMataPelajaran;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use SelectsAssignmentPeriod;
    use WithPagination;

    public bool $showLegacy = false;

    public $sourceSemesterId;

    public string $copyKategori = 'Putri';

    public $search = '';

    public $tingkat = '';

    public string $kategori = '';

    public $assignmentToDelete = null;

    public $showDeleteModal = false;

    protected $queryString = ['search', 'tingkat', 'kategori', 'semesterId'];

    public function mount(): void
    {
        $this->initializeAssignmentPeriod(request()->integer('semesterId') ?: null);
        $this->copyKategori = auth()->user()->kategoriDiizinkan()[0] ?? '';
    }

    public function updatedShowLegacy(): void
    {
        $this->resetPage();
    }

    public function copyAssignments(): void
    {
        $semester = $this->validateAssignmentPeriod();
        $this->validate(['sourceSemesterId' => 'required|integer', 'copyKategori' => 'required|in:Putra,Putri']);
        $result = app(CopyTeacherAssignments::class)->handle((int) $this->sourceSemesterId, $semester->id, $this->copyKategori);
        session()->flash('message', $result['copied'].' penugasan disalin; '.$result['skipped'].' duplikat dilewati. Nilai dan penugasan lama tidak diubah.');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingTingkat()
    {
        $this->resetPage();
    }

    public function updatingKategori(): void
    {
        $this->resetPage();
    }

    public function deleteAssignment(): void
    {
        if (! $this->assignmentToDelete) {
            return;
        }
        DB::transaction(function (): void {
            $record = GuruMataPelajaran::forAdmin()->findOrFail($this->assignmentToDelete);
            if ($record->semester_id) {
                Semester::whereKey($record->semester_id)->lockForUpdate()->firstOrFail();
            }
            $assignment = GuruMataPelajaran::forAdmin()->lockForUpdate()->findOrFail($this->assignmentToDelete);
            if ($assignment->semester_id != $record->semester_id) {
                throw \Illuminate\Validation\ValidationException::withMessages(['assignmentToDelete' => 'Penugasan telah berubah. Muat ulang halaman sebelum menghapus.']);
            }
            if ($assignment->hasRecordedGrades()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['assignmentToDelete' => 'Penugasan sudah memiliki nilai dan dipertahankan untuk akses riwayat.']);
            }
            $assignment->delete();
        });
        $this->showDeleteModal = false;
        $this->assignmentToDelete = null;
        session()->flash('message', 'Penugasan berhasil dihapus.');
    }

    public function confirmDelete($id)
    {
        $this->assignmentToDelete = $id;
        $this->showDeleteModal = true;
    }

    public function render()
    {
        $assignments = DB::table('guru_mata_pelajaran')
            ->join('gurus_rapor', 'guru_mata_pelajaran.guru_id', '=', 'gurus_rapor.id')
            ->where('gurus_rapor.sekolah_id', auth()->user()->sekolah_id)
            ->whereIn('guru_mata_pelajaran.kategori', auth()->user()->kategoriDiizinkan())
            ->when($this->showLegacy, fn ($q) => $q->whereNull('guru_mata_pelajaran.semester_id'),
                fn ($q) => $q->where('guru_mata_pelajaran.semester_id', $this->semesterId))
            ->join('mata_pelajarans', 'guru_mata_pelajaran.mata_pelajaran_id', '=', 'mata_pelajarans.id')
            ->where('mata_pelajarans.sekolah_id', auth()->user()->sekolah_id)
            ->select(
                'guru_mata_pelajaran.id',
                'guru_mata_pelajaran.semester_id',
                'gurus_rapor.nama as guru_nama',
                'gurus_rapor.nip',
                'mata_pelajarans.nama as mapel_nama',
                'guru_mata_pelajaran.tingkat',
                'guru_mata_pelajaran.kategori'
            )
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('gurus_rapor.nama', 'like', '%'.$this->search.'%')
                        ->orWhere('gurus_rapor.nip', 'like', '%'.$this->search.'%')
                        ->orWhere('mata_pelajarans.nama', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->tingkat, function ($query) {
                $query->where('guru_mata_pelajaran.tingkat', $this->tingkat);
            })
            ->when($this->kategori, function ($query) {
                $query->where('guru_mata_pelajaran.kategori', $this->kategori);
            })
            ->orderBy('gurus_rapor.nama')
            ->paginate(15);

        $periodData = $this->assignmentPeriodData();
        $sources = Semester::with('tahunAjaran')->whereHas('tahunAjaran', fn ($q) => $q->where('sekolah_id', auth()->user()->sekolah_id))
            ->when($periodData['semester'], fn ($q) => $q->where('tanggal_mulai', '<', $periodData['semester']->tanggal_mulai), fn ($q) => $q->whereRaw('1=0'))
            ->orderByDesc('tanggal_mulai')->get();

        return view('livewire.admin.penugasan-guru.index', [
            'assignments' => $assignments,
            ...$periodData,
            'sourceSemesters' => $sources,
            'legacyCount' => GuruMataPelajaran::forAdmin()->whereNull('semester_id')->count(),
        ])->layout('layouts.app', ['title' => 'Penugasan Guru']);
    }
}
