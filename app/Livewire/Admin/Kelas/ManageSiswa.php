<?php

namespace App\Livewire\Admin\Kelas;

use App\Actions\EnrollStudentInClass;
use App\Actions\TransferClassStudents;
use App\Models\KelasRapor;
use App\Models\SiswaRapor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ManageSiswa extends Component
{
    use WithPagination;

    #[Locked]
    public $kelasId;

    public $kelas;

    public $siswaId;

    public $kelasPindahId;

    public $confirmingDeletion = false;

    public $siswaToDelete = null;

    /** @var list<int|string> */
    public array $selectedSiswaIds = [];

    /** @var list<int> */
    #[Locked]
    public array $siswaIdsToDelete = [];

    public $editingNamaArabic = [];

    public $namaArabicValues = [];

    // Search properties
    public $searchSiswa = '';

    public $selectedSiswa = null;

    public $showDropdown = false;

    protected $rules = [
        'siswaId' => 'required|exists:siswas_rapor,id',
    ];

    protected $messages = [
        'siswaId.required' => 'Pilih siswa terlebih dahulu',
        'siswaId.exists' => 'Siswa tidak ditemukan',
    ];

    public function mount($kelasId)
    {
        $this->kelasId = $kelasId;
        $this->kelas = $this->kelasDiizinkan();
    }

    public function updatedSearchSiswa()
    {
        $this->showDropdown = true;
        $this->selectedSiswa = null;
        $this->resetPage('searchSiswaPage');
    }

    public function selectSiswa($siswaId, $siswaNama)
    {
        $this->siswaId = $siswaId;
        $this->selectedSiswa = ['id' => $siswaId, 'nama' => $siswaNama];
        $this->searchSiswa = '';
        $this->showDropdown = false;
    }

    public function addSiswa()
    {
        $this->kelas = $this->kelasDiizinkan();
        $this->validate();
        app(EnrollStudentInClass::class)->handle((int) $this->siswaId, (int) $this->kelasId);

        session()->flash('message', 'Siswa berhasil ditambahkan ke kelas.');

        // Reset form
        $this->reset(['siswaId', 'searchSiswa', 'selectedSiswa']);
    }

    protected function kelasDiizinkan(): KelasRapor
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        return KelasRapor::with('tahunAjaran')
            ->whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))
            ->findOrFail($this->kelasId);
    }

    protected function anggotaKelasQuery(): Builder
    {
        $kelas = $this->kelasDiizinkan();

        return SiswaRapor::where('sekolah_id', auth()->user()->sekolah_id)->where('kategori', $kelas->kategori)
            ->whereHas('kelas', fn ($query) => $query->where('kelas_rapor.id', $kelas->id));
    }

    public function pilihHalamanIni(): void
    {
        $ids = $this->anggotaKelasQuery()->orderBy('nama')->orderBy('id')->paginate(10)->pluck('id')
            ->map(fn ($id) => (string) $id)->all();
        $this->selectedSiswaIds = array_values(array_unique(array_merge(array_map('strval', $this->selectedSiswaIds), $ids)));
    }

    public function pindahkanSiswa(): void
    {
        $this->kelas = $this->kelasDiizinkan();
        $this->validate(['kelasPindahId' => 'required|integer']);
        $count = app(TransferClassStudents::class)->handle((int) $this->kelasId, (int) $this->kelasPindahId, $this->selectedSiswaIds);
        $this->selectedSiswaIds = [];
        $this->kelasPindahId = null;
        $this->cancelDelete();
        $this->resetPage();
        $this->resetPage('searchSiswaPage');
        session()->flash('message', $count.' siswa berhasil dipindahkan beserta nilai tahun ini. Data tahun lain tetap tersimpan.');
    }

    public function confirmBulkDelete(): void
    {
        $this->validate([
            'selectedSiswaIds' => 'required|array|min:1|max:1000',
            'selectedSiswaIds.*' => 'required|integer|distinct',
        ], ['selectedSiswaIds.required' => 'Pilih minimal satu siswa untuk dikeluarkan.']);
        $ids = array_map('intval', $this->selectedSiswaIds);
        $this->pastikanAnggota($ids);
        $this->siswaIdsToDelete = $ids;
        $this->confirmingDeletion = true;
    }

    public function confirmDelete(int $siswaId): void
    {
        $this->pastikanAnggota([$siswaId]);
        $this->siswaToDelete = $siswaId;
        $this->siswaIdsToDelete = [$siswaId];
        $this->confirmingDeletion = true;
    }

    /** @param list<int> $ids */
    protected function pastikanAnggota(array $ids): void
    {
        if ($this->anggotaKelasQuery()->whereIn('id', $ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['selectedSiswaIds' => 'Pilihan siswa tidak sesuai anggota kelas ini. Muat ulang halaman dan pilih kembali.']);
        }
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeletion = false;
        $this->siswaToDelete = null;
        $this->siswaIdsToDelete = [];
    }

    public function deleteSiswa(): void
    {
        $this->kelas = $this->kelasDiizinkan();
        if (! $this->confirmingDeletion || $this->siswaIdsToDelete === []) {
            return;
        }
        $ids = $this->siswaIdsToDelete;
        sort($ids);
        DB::transaction(function () use ($ids): void {
            $this->anggotaKelasQuery()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            $this->pastikanAnggota($ids);
            DB::table('kelas_siswa')->where('kelas_id', $this->kelasId)->whereIn('siswa_id', $ids)->delete();
        });
        $this->selectedSiswaIds = array_values(array_filter($this->selectedSiswaIds,
            fn ($id) => ! in_array((int) $id, $ids, true)));
        $this->cancelDelete();
        $this->resetPage();
        $this->resetPage('searchSiswaPage');
        session()->flash('message', count($ids).' siswa berhasil dikeluarkan dari kelas. Data siswa tetap tersimpan.');
    }

    public function editNamaArabic($siswaId, $currentValue)
    {
        $this->editingNamaArabic[$siswaId] = true;
        $this->namaArabicValues[$siswaId] = $currentValue;
    }

    public function updateNamaArabic($siswaId)
    {
        $this->kelas = $this->kelasDiizinkan();
        $siswa = SiswaRapor::whereHas('kelas', fn ($query) => $query->where('kelas_rapor.id', $this->kelasId))->findOrFail($siswaId);
        $siswa->update([
            'nama_arabic' => $this->namaArabicValues[$siswaId] ?? null,
        ]);

        $this->editingNamaArabic[$siswaId] = false;
        session()->flash('message', 'Nama Arabic berhasil diperbarui.');
    }

    public function cancelEditNamaArabic($siswaId)
    {
        $this->editingNamaArabic[$siswaId] = false;
        unset($this->namaArabicValues[$siswaId]);
    }

    public function getAvailableSiswasProperty()
    {
        $this->kelas = $this->kelasDiizinkan();
        $query = SiswaRapor::where('sekolah_id', auth()->user()->sekolah_id)
            ->where('kategori', $this->kelas->kategori)
            ->where('status', 'Aktif')
            ->whereDoesntHave('kelas', fn ($query) => $query->where('tahun_ajaran_id', $this->kelas->tahun_ajaran_id));

        // Apply search filter
        if ($this->searchSiswa) {
            $query->where(function ($q) {
                $q->where('nama', 'like', '%'.$this->searchSiswa.'%')
                    ->orWhere('nisn', 'like', '%'.$this->searchSiswa.'%');
            });
        }

        return $query->orderBy('nama')->paginate(10, pageName: 'searchSiswaPage');
    }

    public function render()
    {
        $this->kelas = $this->kelasDiizinkan();
        $siswasDiKelas = $this->anggotaKelasQuery()->orderBy('nama')->orderBy('id')->paginate(10);

        return view('livewire.admin.kelas.manage-siswa', [
            'siswasDiKelas' => $siswasDiKelas,
            'kelasPindahOptions' => KelasRapor::where('tahun_ajaran_id', $this->kelas->tahun_ajaran_id)
                ->where('tingkat', $this->kelas->tingkat)->where('kategori', $this->kelas->kategori)
                ->where('id', '!=', $this->kelasId)->orderBy('nama')->get(),
        ])->layout('layouts.app', ['title' => 'Kelola Siswa - '.$this->kelas->nama]);
    }
}
