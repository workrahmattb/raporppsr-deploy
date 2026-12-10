<?php

namespace App\Livewire\Admin\PenugasanGuru;

use App\Actions\SaveTeacherAssignment;
use App\Concerns\SelectsAssignmentPeriod;
use App\Models\GuruRapor;
use App\Models\MataPelajaran;
use Livewire\Component;

class Create extends Component
{
    use SelectsAssignmentPeriod;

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

    public function mount(): void
    {
        $this->kategori = auth()->user()->kategoriDiizinkan()[0] ?? '';
        $this->initializeAssignmentPeriod(request()->integer('semesterId') ?: null);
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
        ]);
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

        return view('livewire.admin.penugasan-guru.create', [
            'gurus' => $gurus,
            'mataPelajarans' => $mataPelajarans,
            'tingkats' => $tingkats,
            ...$this->assignmentPeriodData(),
        ])->layout('layouts.app', ['title' => 'Tambah Penugasan Guru']);
    }
}
