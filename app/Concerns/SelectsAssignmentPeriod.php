<?php

namespace App\Concerns;

use App\Models\Semester;
use App\Models\TahunAjaran;

trait SelectsAssignmentPeriod
{
    public $tahunAjaranId;

    public $semesterId;

    protected function initializeAssignmentPeriod(?int $semesterId = null): void
    {
        $semester = $semesterId ? Semester::whereHas('tahunAjaran', fn ($q) => $q->where('sekolah_id', auth()->user()->sekolah_id))->findOrFail($semesterId) : null;
        $this->tahunAjaranId = $semester?->tahun_ajaran_id ?? TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)
            ->where('is_active', true)->orderByDesc('tanggal_mulai')->value('id');
        $this->semesterId = $semester?->id;
        if (! $semester) {
            $this->selectAssignmentSemester();
        }
    }

    protected function selectAssignmentSemester(): void
    {
        $this->semesterId = Semester::where('tahun_ajaran_id', $this->tahunAjaranId)
            ->whereHas('tahunAjaran', fn ($q) => $q->where('sekolah_id', auth()->user()->sekolah_id))
            ->orderByDesc('is_active')->orderByDesc('tanggal_mulai')->value('id');
    }

    public function updatedTahunAjaranId(): void
    {
        $this->selectAssignmentSemester();
        $this->resetValidation();
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    public function updatedSemesterId(): void
    {
        $this->resetValidation();
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    protected function validateAssignmentPeriod(): Semester
    {
        $this->validate(['tahunAjaranId' => 'required|integer', 'semesterId' => 'required|integer']);

        return Semester::where('tahun_ajaran_id', $this->tahunAjaranId)
            ->whereHas('tahunAjaran', fn ($q) => $q->where('sekolah_id', auth()->user()->sekolah_id))->findOrFail($this->semesterId);
    }

    /** @return array<string, mixed> */
    protected function assignmentPeriodData(): array
    {
        $tahun = $this->tahunAjaranId ? TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)->findOrFail($this->tahunAjaranId) : null;

        return [
            'tahunAjarans' => TahunAjaran::where('sekolah_id', auth()->user()->sekolah_id)->orderByDesc('tanggal_mulai')->get(),
            'semesters' => Semester::where('tahun_ajaran_id', $tahun?->id)->orderBy('tanggal_mulai')->get(),
            'tahunAjaran' => $tahun,
            'semester' => $this->semesterId ? Semester::where('tahun_ajaran_id', $tahun?->id)->findOrFail($this->semesterId) : null,
        ];
    }
}
