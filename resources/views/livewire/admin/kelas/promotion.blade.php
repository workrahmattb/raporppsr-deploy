<div>
    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Kenaikan Kelas</h1>
            <p class="mt-1 text-gray-600">{{ $kelas->nama }} ({{ $kelas->kategori }}) · Tingkat {{ $kelas->tingkat }} · {{ $kelas->tahunAjaran->tahun }}</p>
        </div>
        <a href="{{ route('admin.kelas.manage-siswa', $kelas->id) }}" wire:navigate class="text-blue-600 hover:underline">Kembali ke kelas</a>
    </div>
    @if(session()->has('message'))
        <div role="status" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4 text-green-800">{{ session('message') }}</div>
    @endif
    <div class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
        Pilih siswa dan proses per kelompok keputusan. Naik/Tinggal menambahkan kelas pada tahun berikutnya; Lulus mengubah status siswa.
        Kelas, nilai, dan rapor tahun sebelumnya tetap tersimpan. Keputusan yang sudah diproses tidak bisa ditimpa dari halaman ini.
    </div>
    <form wire:submit="process" wire:confirm="Proses siswa yang dipilih sesuai keputusan dan kelas tujuan ini? Periksa kembali sebelum melanjutkan.">
        <div class="mb-6 grid grid-cols-1 gap-4 rounded-lg bg-white p-6 shadow-md md:grid-cols-2">
            <div>
                <label for="semester-asal" class="mb-2 block text-sm font-medium text-gray-700">Semester akhir kelas asal</label>
                <select id="semester-asal" wire:model.live="semesterId" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                    <option value="">Pilih semester Genap</option>
                    @foreach($semesters as $sem)<option value="{{ $sem->id }}">{{ $sem->nama_lengkap }}</option>@endforeach
                </select>
                @error('semesterId')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="keputusan" class="mb-2 block text-sm font-medium text-gray-700">Keputusan kelompok siswa</label>
                <select id="keputusan" wire:model.live="keputusan" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                    <option value="Naik">Naik kelas</option><option value="Tinggal">Tinggal kelas</option>
                    @if(in_array($kelas->tingkat, ['VI', 'IX', 'XII'], true))<option value="Lulus">Lulus</option>@endif
                </select>
                @error('keputusan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            @if($keputusan !== 'Lulus')
                <div>
                    <label for="tahun-tujuan" class="mb-2 block text-sm font-medium text-gray-700">Tahun ajaran tujuan</label>
                    <select id="tahun-tujuan" wire:model.live="tahunTujuanId" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                        <option value="">Pilih tahun ajaran berikutnya</option>
                        @foreach($years as $year)<option value="{{ $year->id }}">{{ $year->tahun }}</option>@endforeach
                    </select>
                    @error('tahunTujuanId')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="kelas-tujuan" class="mb-2 block text-sm font-medium text-gray-700">Kelas tujuan</label>
                    <select id="kelas-tujuan" wire:model="kelasTujuanId" wire:key="tujuan-{{ $tahunTujuanId }}-{{ $keputusan }}" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                        <option value="">Pilih kelas tujuan</option>
                        @foreach($targets as $target)<option value="{{ $target->id }}">{{ $target->nama }} · {{ $target->tingkat }} · {{ $target->kategori }}</option>@endforeach
                    </select>
                    <p class="mt-2 text-sm text-gray-500">Buat kelas tujuan terlebih dahulu. Naik: satu tingkat lebih tinggi. Tinggal: tingkat yang sama.</p>
                    @error('kelasTujuanId')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            @endif
        </div>
        <div class="rounded-lg bg-white shadow-md">
            <div class="flex flex-wrap items-center gap-3 border-b border-gray-200 p-4">
                <button type="button" wire:click="pilihSemua" class="rounded-lg bg-gray-100 px-3 py-2 text-sm text-gray-800">Pilih semua yang belum diproses</button>
                <button type="button" wire:click="$set('siswaIds', [])" class="text-sm text-gray-600 hover:underline">Kosongkan pilihan</button>
                <span class="text-sm text-gray-600">{{ count($siswaIds) }} siswa dipilih</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50"><tr>
                        <th class="px-4 py-3 text-left text-sm">Pilih</th><th class="px-4 py-3 text-left text-sm">No</th>
                        <th class="px-4 py-3 text-left text-sm">NISN</th><th class="px-4 py-3 text-left text-sm">Nama siswa</th><th class="px-4 py-3 text-left text-sm">Keputusan tersimpan</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($siswas as $siswa)
                            <tr wire:key="promosi-{{ $siswa->id }}">
                                <td class="px-4 py-3"><input type="checkbox" wire:model.live="siswaIds" value="{{ $siswa->id }}" aria-label="Pilih {{ $siswa->nama }}" @disabled($siswa->status !== 'Aktif' || $decisions->has($siswa->id))></td>
                                <td class="px-4 py-3">{{ $loop->iteration }}</td><td class="px-4 py-3">{{ $siswa->nisn }}</td><td class="px-4 py-3">{{ $siswa->nama }} <span class="text-sm text-gray-500">({{ $siswa->status }})</span></td>
                                <td class="px-4 py-3 text-sm">{{ $decisions->get($siswa->id)?->keputusan ?? 'Belum diproses' }} @if($decisions->get($siswa->id)?->naik_ke_kelas) · {{ $decisions->get($siswa->id)->naik_ke_kelas }} @endif</td>
                            </tr>
                        @empty<tr><td colspan="5" class="p-6 text-center text-gray-500">Belum ada siswa di kelas asal.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 p-4">
                @foreach($errors->all() as $error)<p class="mb-2 text-sm text-red-600">{{ $error }}</p>@endforeach
                <button type="submit" wire:loading.attr="disabled" wire:target="process" class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700 disabled:opacity-50">Proses {{ count($siswaIds) }} siswa</button>
                <span wire:loading wire:target="process" class="ml-3 text-sm text-gray-600">Memproses...</span>
            </div>
        </div>
    </form>
</div>
