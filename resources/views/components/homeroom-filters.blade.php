@props(['tahunAjarans', 'kelasOptions', 'tahunAjaranId'])
<div class="mb-6 grid grid-cols-1 gap-4 rounded-lg bg-white p-4 shadow-md md:grid-cols-2">
    <div>
        <label for="tahun-wali" class="mb-2 block text-sm font-medium text-gray-700">Tahun Ajaran</label>
        <select id="tahun-wali" wire:model.live="tahunAjaranId" class="w-full rounded-lg border border-gray-300 px-3 py-2">
            <option value="">Pilih Tahun Ajaran</option>
            @foreach($tahunAjarans as $tahun)<option value="{{ $tahun->id }}">{{ $tahun->tahun }}{{ $tahun->is_active ? ' (Aktif)' : '' }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="kelas-wali" class="mb-2 block text-sm font-medium text-gray-700">Kelas yang diwalikan</label>
        <select id="kelas-wali" wire:model.live="kelasId" wire:key="kelas-wali-{{ $tahunAjaranId }}" class="w-full rounded-lg border border-gray-300 px-3 py-2">
            <option value="">Pilih Kelas</option>
            @foreach($kelasOptions as $item)<option value="{{ $item->id }}">{{ $item->nama }} · {{ $item->kategori }} · {{ $item->tingkat }}</option>@endforeach
        </select>
        @if($tahunAjaranId && $kelasOptions->isEmpty())
            <p class="mt-2 text-sm text-gray-600">Belum ada kelas yang ditugaskan kepada akun Anda pada tahun ini. Minta admin mengatur wali kelas pada kelas tahun ajaran tersebut.</p>
        @endif
    </div>
</div>
