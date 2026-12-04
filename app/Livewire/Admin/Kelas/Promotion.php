<?php

namespace App\Livewire\Admin\Kelas;

use App\Actions\PromoteClassStudents;
use App\Models\KelasRapor;
use App\Models\KenaikanKelas;
use App\Models\Semester;
use App\Models\TahunAjaran;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Promotion extends Component
{
    #[Locked]
    public int $kelasId;

    public $semesterId;

    public $tahunTujuanId;

    public $kelasTujuanId;

    public string $keputusan = 'Naik';

    /** @var list<int|string> */
    public array $siswaIds = [];

    protected function kelasAsal(): KelasRapor
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        return KelasRapor::with('tahunAjaran')
            ->whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))
            ->findOrFail($this->kelasId);
    }

    public function mount(int $kelasId): void
    {
        $this->kelasId = $kelasId;
        $kelas = $this->kelasAsal();
        $this->semesterId = Semester::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->where('nama', 'Genap')->value('id');
        $this->tahunTujuanId = TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)
            ->where('tanggal_mulai', '>', $kelas->tahunAjaran->tanggal_mulai)->where('is_active', true)
            ->orderByDesc('tanggal_mulai')->value('id');
    }

    public function updatedTahunTujuanId(): void
    {
        $this->kelasTujuanId = null;
        $this->resetValidation();
    }

    public function updatedKeputusan(): void
    {
        $this->kelasTujuanId = null;
        $this->resetValidation();
    }

    public function updatedSemesterId(): void
    {
        $this->siswaIds = [];
        $this->resetValidation();
    }

    public function pilihSemua(): void
    {
        $kelas = $this->kelasAsal();
        $this->siswaIds = $kelas->siswas()->where('status', 'Aktif')
            ->where('sekolah_id', auth()->user()->sekolah_id)->where('kategori', $kelas->kategori)
            ->whereNotIn('siswas_rapor.id', KenaikanKelas::where('semester_id', $this->semesterId)->select('siswa_id'))
            ->pluck('siswas_rapor.id')->map(fn ($id) => (string) $id)->all();
    }

    public function process(): void
    {
        $this->kelasAsal();
        $this->validate([
            'semesterId' => 'required|integer',
            'keputusan' => 'required|in:Naik,Tinggal,Lulus',
            'tahunTujuanId' => 'required_unless:keputusan,Lulus|nullable|integer',
            'kelasTujuanId' => 'required_unless:keputusan,Lulus|nullable|integer',
            'siswaIds' => 'required|array|min:1|max:500',
            'siswaIds.*' => 'required|integer|distinct',
        ]);
        if ($this->keputusan !== 'Lulus') {
            KelasRapor::where('tahun_ajaran_id', $this->tahunTujuanId)->findOrFail($this->kelasTujuanId);
        }
        $count = app(PromoteClassStudents::class)->handle($this->kelasId, (int) $this->semesterId, $this->keputusan,
            $this->keputusan === 'Lulus' ? null : (int) $this->kelasTujuanId, $this->siswaIds);
        $this->siswaIds = [];
        session()->flash('message', $count.' siswa berhasil diproses: '.$this->keputusan.'. Riwayat kelas lama tetap tersimpan.');
    }

    public function render(): View
    {
        $kelas = $this->kelasAsal();
        $years = TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)
            ->where('tanggal_mulai', '>', $kelas->tahunAjaran->tanggal_mulai)->orderBy('tanggal_mulai')->get();
        $rank = app(PromoteClassStudents::class)->tingkatAngka($kelas->tingkat);
        $targetRank = $this->keputusan === 'Tinggal' ? $rank : $rank + 1;
        $targets = KelasRapor::where('tahun_ajaran_id', $this->tahunTujuanId)->where('kategori', $kelas->kategori)
            ->whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id)
                ->where('tanggal_mulai', '>', $kelas->tahunAjaran->tanggal_mulai))
            ->orderBy('nama')->get()->filter(fn ($item) => app(PromoteClassStudents::class)->tingkatAngka($item->tingkat) === $targetRank);

        $siswas = $kelas->siswas()->where('sekolah_id', auth()->user()->sekolah_id)->where('kategori', $kelas->kategori)->orderBy('nama')->get();

        return view('livewire.admin.kelas.promotion', [
            'kelas' => $kelas,
            'siswas' => $siswas,
            'decisions' => KenaikanKelas::where('semester_id', $this->semesterId)->whereIn('siswa_id', $siswas->pluck('id'))->get()->keyBy('siswa_id'),
            'years' => $years,
            'targets' => $targets,
            'semesters' => Semester::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->where('nama', 'Genap')->get(),
        ])->layout('layouts.app', ['title' => 'Kenaikan Kelas']);
    }
}
