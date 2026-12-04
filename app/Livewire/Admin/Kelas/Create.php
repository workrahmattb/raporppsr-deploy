<?php

namespace App\Livewire\Admin\Kelas;

use App\Models\GuruRapor;
use App\Models\KelasRapor;
use App\Models\TahunAjaran;
use Livewire\Component;

class Create extends Component
{
    public $tahun_ajaran_id = '';

    public $wali_kelas_id = '';

    public $nama = '';

    public $tingkat = '';

    public string $kategori = 'Putri';

    protected $rules = [
        'kategori' => 'required|in:Putra,Putri',
        'tahun_ajaran_id' => 'required|exists:tahun_ajarans,id',
        'wali_kelas_id' => 'nullable|exists:gurus_rapor,id',
        'nama' => 'required|string|max:255',
        'tingkat' => 'required|integer|min:1|max:12',
    ];

    protected $messages = [
        'kategori.required' => 'Kategori kelas harus dipilih',
        'kategori.in' => 'Kategori kelas harus Putra atau Putri',
        'tahun_ajaran_id.required' => 'Tahun ajaran harus dipilih',
        'nama.required' => 'Nama kelas harus diisi',
        'tingkat.required' => 'Tingkat harus dipilih',
        'tingkat.min' => 'Tingkat minimal 1',
        'tingkat.max' => 'Tingkat maksimal 12',
        'kapasitas.required' => 'Kapasitas harus diisi',
        'kapasitas.min' => 'Kapasitas minimal 1',
        'kapasitas.max' => 'Kapasitas maksimal 100',
    ];

    public function mount(): void
    {
        $this->kategori = auth()->user()->kategoriDiizinkan()[0] ?? '';
        $this->tahun_ajaran_id = TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)
            ->where('is_active', true)->orderByDesc('tanggal_mulai')->orderByDesc('id')->value('id') ?? '';
    }

    public function save()
    {
        $this->validate();

        KelasRapor::create([
            'sekolah_id' => auth()->user()->sekolah_id,
            'tahun_ajaran_id' => $this->tahun_ajaran_id,
            'kategori' => $this->kategori,
            'wali_kelas_id' => $this->wali_kelas_id ?: null,
            'nama' => $this->nama,
            'tingkat' => $this->convertToRoman($this->tingkat),
        ]);

        session()->flash('message', 'Kelas berhasil ditambahkan.');

        return redirect()->route('admin.kelas.index');
    }

    private function convertToRoman($number)
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];

        return $map[$number] ?? $number;
    }

    public function render()
    {
        $tahunAjarans = TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)
            ->orderBy('tahun', 'desc')
            ->get();

        $waliKelas = GuruRapor::where('sekolah_id', auth()->user()->sekolah_id)
            ->where('status', 'Aktif')
            ->orderBy('nama')
            ->get();

        return view('livewire.admin.kelas.create', [
            'tahunAjarans' => $tahunAjarans,
            'waliKelas' => $waliKelas,
        ])->layout('layouts.app', ['title' => 'Tambah Kelas']);
    }
}
