<?php

namespace App\Livewire\Admin\Kelas;

use App\Models\KelasRapor;
use App\Models\TahunAjaran;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public $search = '';

    public $tahun_ajaran_filter = '';

    public string $kategori_filter = '';

    public $confirmingDeletion = false;

    public $kelasToDelete = null;

    protected $queryString = ['search', 'tahun_ajaran_filter', 'kategori_filter'];

    public function mount(): void
    {
        if (! request()->has('tahun_ajaran_filter')) {
            $this->tahun_ajaran_filter = TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)
                ->where('is_active', true)->orderByDesc('tanggal_mulai')->orderByDesc('id')->value('id') ?? '';
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingTahunAjaranFilter()
    {
        $this->resetPage();
    }

    public function updatingKategoriFilter(): void
    {
        $this->resetPage();
    }

    public function confirmDelete($id)
    {
        $this->kelasToDelete = $id;
        $this->confirmingDeletion = true;
    }

    public function delete()
    {
        $kelas = KelasRapor::findOrFail($this->kelasToDelete);
        $kelas->delete();

        $this->confirmingDeletion = false;
        $this->kelasToDelete = null;

        session()->flash('message', 'Kelas berhasil dihapus.');
    }

    public function render()
    {
        $tahunAjarans = \App\Models\TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)
            ->orderBy('tahun', 'desc')
            ->get();

        $kelas = KelasRapor::with(['tahunAjaran', 'waliKelas'])
            ->whereHas('tahunAjaran', function ($q) {
                $q->where('sekolah_id', auth()->user()->sekolah_id);
            })
            ->when($this->search, function ($query) {
                $search = '%'.$this->search.'%';
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', $search)
                        ->orWhere('tingkat', 'like', $search)
                        ->orWhereHas('siswas', function ($sq) use ($search) {
                            $sq->where('nama', 'like', $search)
                                ->orWhere('nisn', 'like', $search);
                        });
                });
            })
            ->when($this->tahun_ajaran_filter, function ($query) {
                $query->where('tahun_ajaran_id', $this->tahun_ajaran_filter);
            })
            ->when($this->kategori_filter, function ($query) {
                $query->where('kategori', $this->kategori_filter);
            })
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->paginate(15);

        return view('livewire.admin.kelas.index', [
            'kelas' => $kelas,
            'tahunAjarans' => $tahunAjarans,
        ])->layout('layouts.app', ['title' => 'Kelola Kelas']);
    }
}
