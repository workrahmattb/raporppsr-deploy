@props(['legacyCount', 'showLegacy', 'semesterId', 'sourceSemesters'])
@foreach($errors->all() as $error)<p role="alert" class="mb-3 text-sm text-red-600">{{ $error }}</p>@endforeach
@if($legacyCount > 0)
    <div class="mb-4 rounded-lg bg-blue-50 p-4 text-sm text-blue-900">
        {{ $legacyCount }} penugasan lama tanpa periode dipertahankan sebagai arsip. Migrasi menyiapkan penugasan periode aktif dan periode yang terbukti dari nilai; periksa daftar setiap periode.
        <label class="mt-2 block"><input type="checkbox" wire:model.live="showLegacy"> Tampilkan arsip tanpa periode</label>
    </div>
@endif
@if(!$showLegacy && $semesterId)
    <div class="mb-6 rounded-lg bg-white p-4 shadow-md">
        <h2 class="mb-3 font-semibold text-gray-800">Salin penugasan ke periode yang dipilih di atas</h2>
        <div class="flex flex-wrap items-center gap-3">
            <select wire:model="sourceSemesterId" wire:key="sumber-{{ $semesterId }}" aria-label="Semester sumber" class="rounded-lg border border-gray-300 px-3 py-2">
                <option value="">Pilih periode sumber sebelumnya</option>
                @foreach($sourceSemesters as $source)<option value="{{ $source->id }}">{{ $source->nama_lengkap }}</option>@endforeach
            </select>
            <select wire:model="copyKategori" aria-label="Kategori yang disalin" class="rounded-lg border border-gray-300 px-3 py-2">
                @foreach(auth()->user()->kategoriDiizinkan() as $allowed)<option value="{{ $allowed }}">{{ $allowed }}</option>@endforeach
            </select>
            <button type="button" wire:click="copyAssignments" wire:confirm="Salin penugasan dari periode sumber ke periode tujuan yang dipilih? Duplikat dilewati; nilai tidak disalin atau diubah." wire:loading.attr="disabled" class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Salin Penugasan</button>
        </div>
        <p class="mt-2 text-sm text-gray-500">Hanya menambahkan penugasan yang belum ada. Sumber dan nilai tetap tersimpan.</p>
    </div>
@endif
