<?php

namespace App\Livewire\Admin\PenugasanGuru;

use App\Actions\SaveTeacherAssignment;
use App\Concerns\SelectsAssignmentPeriod;
use App\Models\GuruRapor;
use App\Models\MataPelajaran;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Edit extends Component
{
    use SelectsAssignmentPeriod;

    #[\Livewire\Attributes\Locked]
    public $assignmentId;

    public $guru_id = '';

    public $mata_pelajaran_id = '';

    public $tingkat = '';

    public string $kategori = 'Putri';

    protected $rules = [
        'kategori' => 'required|in:Putra,Putri',
        'guru_id' => 'required|exists:gurus_rapor,id',
        'mata_pelajaran_id' => 'required|exists:mata_pelajarans,id',
        'tingkat' => 'required|in:VII,VIII,IX,X,XI,XII',
    ];

    protected $messages = [
        'kategori.required' => 'Pilih kategori kelas',
        'kategori.in' => 'Kategori kelas harus Putra atau Putri',
        'guru_id.required' => 'Guru harus dipilih',
        'mata_pelajaran_id.required' => 'Mata pelajaran harus dipilih',
        'tingkat.required' => 'Tingkat harus dipilih',
        'tingkat.in' => 'Pilih tingkat yang valid (VII, VIII, IX, X, XI, atau XII)',
    ];

    public function mount($id)
    {
        $assignment = DB::table('guru_mata_pelajaran')->where('id', $id)->first();

        if (! $assignment) {
            abort(404);
        }

        abort_unless(auth()->user()->dapatMengaksesKategori($assignment->kategori), 403);
        abort_unless(GuruRapor::where('sekolah_id', auth()->user()->sekolah_id)->whereKey($assignment->guru_id)->exists(), 403);
        $this->initializeAssignmentPeriod($assignment->semester_id);
        $this->assignmentId = $id;
        $this->guru_id = $assignment->guru_id;
        $this->mata_pelajaran_id = $assignment->mata_pelajaran_id;
        $this->tingkat = $assignment->tingkat;
        $this->kategori = $assignment->kategori;
    }

    public function save(): void
    {
        $this->validate();
        $semester = $this->validateAssignmentPeriod();
        app(SaveTeacherAssignment::class)->handle([
            'guru_id' => $this->guru_id,
            'mata_pelajaran_id' => $this->mata_pelajaran_id,
            'tingkat' => $this->tingkat,
            'kategori' => $this->kategori,
            'semester_id' => $semester->id,
        ], (int) $this->assignmentId);
        session()->flash('message', 'Penugasan guru berhasil disimpan.');
        $this->redirectRoute('admin.penugasan-guru.index', ['semesterId' => $semester->id], navigate: true);
    }

    public function render()
    {
        $gurus = GuruRapor::where('sekolah_id', auth()->user()->sekolah_id)
            ->where('status', 'Aktif')
            ->orderBy('nama')
            ->get();

        $mataPelajarans = MataPelajaran::where('sekolah_id', auth()->user()->sekolah_id)
            ->orderBy('nama')
            ->get();

        $tingkats = ['VII' => 'VII', 'VIII' => 'VIII', 'IX' => 'IX', 'X' => 'X', 'XI' => 'XI', 'XII' => 'XII'];

        return view('livewire.admin.penugasan-guru.edit', [
            'gurus' => $gurus,
            'mataPelajarans' => $mataPelajarans,
            'tingkats' => $tingkats,
            ...$this->assignmentPeriodData(),
        ])->layout('layouts.app', ['title' => 'Edit Penugasan Guru']);
    }
}
