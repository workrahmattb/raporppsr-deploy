<?php

namespace App\Livewire\WaliKelas\Rapor;

use App\Models\CatatanWaliKelas;
use App\Models\Kehadiran;
use App\Models\Nilai;
use App\Models\NilaiSikap;
use App\Models\RaporSetting;
use App\Models\Semester;
use App\Models\SiswaRapor;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Mccarlosen\LaravelMpdf\Facades\LaravelMpdf;

class Preview extends Component
{
    #[Locked]
    public $siswaId;

    #[Locked]
    public $kelasId;

    public $semesterId;

    public $siswa;

    public $semester;

    public $kelas;

    public $nilais = [];

    public $nilaiSikap;

    public $kehadiran;

    public $catatan;

    public function mount($siswaId, $semesterId = null, $kelasId = null): void
    {
        $this->siswaId = $siswaId;
        $this->kelasId = $kelasId ?? request()->query('kelasId');
        $this->semesterId = $semesterId ?? request()->query('semesterId') ?? Semester::where('is_active', true)
            ->whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id)->where('is_active', true))->value('id');
        $this->resolveRaporContext();
        $this->loadNilais();
        $this->loadNilaiSikap();
        $this->loadKehadiran();
        $this->loadCatatan();
    }

    protected function resolveRaporContext(): void
    {
        abort_unless(in_array(auth()->user()?->role, ['guru', 'wali_kelas'], true), 403);
        $this->semester = Semester::with('tahunAjaran')
            ->whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))->findOrFail($this->semesterId);
        $this->siswa = SiswaRapor::where('sekolah_id', auth()->user()->sekolah_id)->findOrFail($this->siswaId);
        $this->kelas = $this->siswa->kelas()->with('waliKelas')
            ->where('tahun_ajaran_id', $this->semester->tahun_ajaran_id)->where('kategori', $this->siswa->kategori)
            ->whereHas('waliKelas', fn ($query) => $query->where('user_id', auth()->id()))
            ->when($this->kelasId, fn ($query) => $query->where('kelas_rapor.id', $this->kelasId))->firstOrFail();
        $this->kelasId = $this->kelas->id;
    }

    public function loadNilais()
    {
        $this->resolveRaporContext();
        if (! $this->semesterId) {
            return;
        }

        $this->nilais = Nilai::where('siswa_id', $this->siswaId)->where('kelas_id', $this->kelas->id)
            ->where('semester_id', $this->semesterId)
            ->with('mataPelajaran')
            ->get();
    }

    public function loadNilaiSikap()
    {
        $this->resolveRaporContext();
        if (! $this->semesterId) {
            return;
        }

        $this->nilaiSikap = NilaiSikap::where('siswa_id', $this->siswaId)
            ->where('semester_id', $this->semesterId)
            ->first();
    }

    public function loadKehadiran()
    {
        $this->resolveRaporContext();
        if (! $this->semesterId) {
            return;
        }

        $this->kehadiran = Kehadiran::where('siswa_id', $this->siswaId)
            ->where('semester_id', $this->semesterId)
            ->first();
    }

    public function loadCatatan()
    {
        $this->resolveRaporContext();
        if (! $this->semesterId) {
            return;
        }

        $this->catatan = CatatanWaliKelas::where('siswa_id', $this->siswaId)
            ->where('semester_id', $this->semesterId)
            ->first();
    }

    public function print($siswaId)
    {
        $semesterId = request()->query('semesterId');
        $this->mount($siswaId, $semesterId);

        // Load rapor settings
        $settings = RaporSetting::getSettings();

        $pdf = LaravelMpdf::loadView('livewire.wali-kelas.rapor.print', [
            'siswa' => $this->siswa,
            'semester' => $this->semester,
            'kelas' => $this->kelas,
            'nilais' => $this->nilais,
            'nilaiSikap' => $this->nilaiSikap,
            'kehadiran' => $this->kehadiran,
            'catatan' => $this->catatan,
            'settings' => $settings,
        ], [], [
            'format' => [215, 330], // F4 size
            'orientation' => 'P',
        ]);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'rapor-'.$this->siswa->nama.'-'.$this->semester->nama.'.pdf');
    }

    public function render()
    {
        $this->resolveRaporContext();

        return view('livewire.wali-kelas.rapor.preview')
            ->layout('layouts.app', ['title' => 'Preview Rapor']);
    }
}
