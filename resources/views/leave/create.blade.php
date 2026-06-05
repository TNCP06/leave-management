@php
    $oldTypeId    = old('leave_type_id');
    $selectedType = $oldTypeId ? collect($types)->firstWhere('id', (int) $oldTypeId) : null;
    $initAttach   = $selectedType?->requires_attachment ? 'true' : 'false';
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Ajukan Cuti</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm rounded-lg">
                <div class="p-6">

                    @if($errors->any())
                        <div class="mb-6 rounded-md bg-red-50 border border-red-200 p-4">
                            <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('leave.store') }}"
                          enctype="multipart/form-data"
                          x-data="{ requiresAttach: {{ $initAttach }} }">
                        @csrf

                        <div class="mb-5">
                            <label for="leave_type_id" class="block text-sm font-medium text-gray-700 mb-1">
                                Jenis Cuti <span class="text-red-500">*</span>
                            </label>
                            <select id="leave_type_id" name="leave_type_id" required
                                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                    @change="requiresAttach = ($event.target.options[$event.target.selectedIndex]?.dataset.attach === '1')">
                                <option value="">— Pilih jenis cuti —</option>
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}"
                                            data-attach="{{ $type->requires_attachment ? '1' : '0' }}"
                                            {{ old('leave_type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }}{{ $type->max_consecutive_days ? ' (maks ' . $type->max_consecutive_days . ' hari berturut)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-5">
                            <div>
                                <label for="start_date" class="block text-sm font-medium text-gray-700 mb-1">
                                    Tanggal Mulai <span class="text-red-500">*</span>
                                </label>
                                <input type="date" id="start_date" name="start_date" required
                                       value="{{ old('start_date') }}"
                                       min="{{ date('Y-m-d') }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                            <div>
                                <label for="end_date" class="block text-sm font-medium text-gray-700 mb-1">
                                    Tanggal Selesai <span class="text-red-500">*</span>
                                </label>
                                <input type="date" id="end_date" name="end_date" required
                                       value="{{ old('end_date') }}"
                                       min="{{ date('Y-m-d') }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            </div>
                        </div>

                        <div class="mb-5">
                            <label for="reason" class="block text-sm font-medium text-gray-700 mb-1">
                                Alasan <span class="text-red-500">*</span>
                            </label>
                            <textarea id="reason" name="reason" rows="4" required
                                      class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                      placeholder="Uraikan alasan pengajuan cuti (min. 5 karakter)...">{{ old('reason') }}</textarea>
                        </div>

                        <div class="mb-6" x-show="requiresAttach" x-cloak>
                            <label for="attachment" class="block text-sm font-medium text-gray-700 mb-1">
                                Lampiran <span class="text-red-500">*</span>
                            </label>
                            <input type="file" id="attachment" name="attachment"
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   :required="requiresAttach"
                                   class="w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            <p class="mt-1 text-xs text-gray-500">PDF, JPG, atau PNG · maks 2 MB</p>
                        </div>

                        <div class="flex items-center gap-3 pt-2 border-t border-gray-100">
                            <button type="submit"
                                    class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700 transition">
                                Kirim Pengajuan
                            </button>
                            <a href="{{ route('dashboard') }}"
                               class="px-5 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-50 transition">
                                Batal
                            </a>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
