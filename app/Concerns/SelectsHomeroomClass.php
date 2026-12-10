<?php

namespace App\Concerns;

use App\Models\KelasRapor;
use App\Models\Semester;
use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Builder;

trait SelectsHomeroomClass
{
    public $tahunAjaranId;

    public $kelasId;

    protected function kelasWaliQuery(): Builder
    {
        abort_unless(in_array(auth()->user()?->role, ['guru', 'wali_kelas'], true), 403);

        return KelasRapor::whereHas('waliKelas', fn ($query) => $query->where('user_id', auth()->id()))
            ->whereHas('tahunAjaran', fn ($query) => $query->where('sekolah_id', auth()->user()->sekolah_id))
            ->with('tahunAjaran');
    }

    protected function initializeKelasWali(): void
    {
        $this->tahunAjaranId = TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)
            ->where('is_active', true)->orderByDesc('tanggal_mulai')->orderByDesc('id')->value('id');
        if (! $this->tahunAjaranId) {
            $this->tahunAjaranId = TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)
                ->whereIn('id', $this->kelasWaliQuery()->select('tahun_ajaran_id'))
                ->orderByDesc('tanggal_mulai')->value('id');
        }
        $this->pilihKelasWaliPertama();
    }

    protected function pilihKelasWaliPertama(): void
    {
        $this->kelasId = $this->kelasWaliQuery()->where('tahun_ajaran_id', $this->tahunAjaranId)->orderBy('nama')->value('id');
        $this->pilihSemesterKelasWali();
    }

    protected function kelasWali(): ?KelasRapor
    {
        if (! $this->kelasId) {
            return null;
        }

        return $this->kelasWaliQuery()->where('tahun_ajaran_id', $this->tahunAjaranId)->findOrFail($this->kelasId);
    }

    protected function pilihSemesterKelasWali(): void
    {
        $this->kelas = $this->kelasWali();
        $this->semester = $this->kelas
            ? Semester::where('tahun_ajaran_id', $this->kelas->tahun_ajaran_id)->where('is_active', true)->first()
            : null;
        $this->semesterId = $this->semester?->id;
    }

    /** @return array<string, mixed> */
    protected function filterKelasWali(): array
    {
        return [
            'tahunAjarans' => TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)->orderByDesc('tanggal_mulai')->get(),
            'kelasOptions' => $this->kelasWaliQuery()->where('tahun_ajaran_id', $this->tahunAjaranId)->orderBy('nama')->get(),
        ];
    }
}
