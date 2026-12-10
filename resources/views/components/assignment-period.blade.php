@props(['tahunAjarans', 'semesters', 'tahunAjaranId'])
<div class="mb-6 grid grid-cols-1 gap-4 rounded-lg bg-white p-4 shadow-md md:grid-cols-2">
    <div>
        <label for="tahun-penugasan" class="mb-2 block text-sm font-medium text-gray-700">Tahun Ajaran</label>
        <select id="tahun-penugasan" wire:model.live="tahunAjaranId" class="w-full rounded-lg border border-gray-300 px-3 py-2">
            <option value="">Pilih Tahun Ajaran</option>
            @foreach($tahunAjarans as $tahun)<option value="{{ $tahun->id }}">{{ $tahun->tahun }}</option>@endforeach
        </select>
        @error('tahunAjaranId')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="semester-penugasan" class="mb-2 block text-sm font-medium text-gray-700">Semester</label>
        <select id="semester-penugasan" wire:model.live="semesterId" wire:key="semester-penugasan-{{ $tahunAjaranId }}" class="w-full rounded-lg border border-gray-300 px-3 py-2">
            <option value="">Pilih Semester</option>
            @foreach($semesters as $item)<option value="{{ $item->id }}">{{ $item->nama }}</option>@endforeach
        </select>
        @error('semesterId')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
