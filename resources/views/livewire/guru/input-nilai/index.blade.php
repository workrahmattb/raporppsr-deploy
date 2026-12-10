<div>
    <!-- Header -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Input Nilai</h1>
        <p class="text-gray-600 mt-1">Pilih kelas dan mata pelajaran untuk input nilai</p>
    </div>

    <!-- Flash Message -->
    @if (session()->has('message'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            {{ session('message') }}
        </div>
    @endif

    <div class="mb-6 grid grid-cols-1 gap-4 rounded-lg bg-white p-4 shadow-md md:grid-cols-2">
        <div>
            <label for="tahun-input-nilai" class="mb-2 block text-sm font-medium text-gray-700">Tahun Ajaran</label>
            <select id="tahun-input-nilai" wire:model.live="tahunAjaranId" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                <option value="">Pilih Tahun Ajaran</option>
                @foreach($tahunAjarans as $tahun)<option value="{{ $tahun->id }}">{{ $tahun->tahun }}{{ $tahun->is_active ? ' (Aktif)' : '' }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="semester-input-nilai" class="mb-2 block text-sm font-medium text-gray-700">Semester</label>
            <select id="semester-input-nilai" wire:model.live="semesterId" wire:key="semester-input-{{ $tahunAjaranId }}" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                <option value="">Pilih Semester</option>
                @foreach($semesters as $item)<option value="{{ $item->id }}">{{ $item->nama }}</option>@endforeach
            </select>
        </div>
        <p class="text-sm text-gray-600 md:col-span-2">{{ $canEdit ? 'Semester aktif: nilai dapat diinput dan disimpan.' : 'Periode tidak aktif: nilai hanya dapat dilihat.' }}</p>
    </div>

    <!-- Assignments Table -->
    <div class="bg-white rounded-lg shadow-md overflow-x-auto">
        @if($assignments->count() > 0)
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kelas</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tingkat</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mata Pelajaran</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($assignments as $assignment)
                        <tr class="hover:bg-gray-50" wire:key="penugasan-{{ $assignment->kelas_id }}-{{ $assignment->mata_pelajaran_id }}">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $assignment->kelas_nama }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                    {{ $assignment->kelas_tingkat }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900">{{ $assignment->mata_pelajaran_nama }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                @if($semesterId)
                                <a href="{{ route('guru.input-nilai.form', ['kelasId' => $assignment->kelas_id, 'mataPelajaranId' => $assignment->mata_pelajaran_id, 'semesterId' => $semesterId]) }}"
                                   wire:navigate
                                   class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                    {{ $canEdit ? 'Input Nilai' : 'Lihat Nilai' }}
                                </a>
                                @else
                                    <span class="text-sm text-gray-500">Pilih semester dahulu</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="px-6 py-12 text-center text-gray-500">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <p class="mt-2">Belum ada kelas sesuai penugasan pada tahun ajaran ini</p>
                <p class="text-sm text-gray-400 mt-1">Hubungi admin untuk assign mata pelajaran ke kelas</p>
            </div>
        @endif
    </div>
</div>
