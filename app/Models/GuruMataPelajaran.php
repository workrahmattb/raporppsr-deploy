<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuruMataPelajaran extends Model
{
    use HasFactory;

    protected $table = 'guru_mata_pelajaran';

    protected $fillable = [
        'guru_id',
        'mata_pelajaran_id',
        'tingkat',
        'kategori',
        'semester_id',
    ];

    public function scopeForAdmin(Builder $query): Builder
    {
        return $query->whereIn('kategori', auth()->user()->kategoriDiizinkan())
            ->whereHas('guru', fn ($q) => $q->where('sekolah_id', auth()->user()->sekolah_id))
            ->whereHas('mataPelajaran', fn ($q) => $q->where('sekolah_id', auth()->user()->sekolah_id));
    }

    public function hasRecordedGrades(): bool
    {
        return Nilai::where('guru_id', $this->guru_id)->where('mata_pelajaran_id', $this->mata_pelajaran_id)
            ->when($this->semester_id, fn ($q) => $q->where('semester_id', $this->semester_id))
            ->whereHas('kelas', fn ($q) => $q->where('tingkat', $this->tingkat)->where('kategori', $this->kategori))->exists();
    }

    public function semester(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    // Relationships
    public function guru()
    {
        return $this->belongsTo(GuruRapor::class, 'guru_id');
    }

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function kelas()
    {
        return $this->hasMany(KelasRapor::class, 'tingkat', 'tingkat');
    }
}
