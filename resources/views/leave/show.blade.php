@php
    $stateName = $leave->status::$name;

    $canDecide = !$leave->status->isTerminal() && (
        ($stateName === 'pending_supervisor' && $leave->current_approver_id === auth()->id()) ||
        ($stateName === 'pending_hr' && auth()->user()->isHrAdmin())
    );

    $canCancel = auth()->id() === $leave->user_id
        && in_array($stateName, ['pending_supervisor', 'pending_hr']);

    $verbMap = [
        'submit'  => 'mengajukan',
        'approve' => 'menyetujui',
        'reject'  => 'menolak',
        'cancel'  => 'membatalkan',
    ];

    $approveUrl = route('leave.approve', $leave);
    $rejectUrl  = route('leave.reject', $leave);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Detail Pengajuan &mdash; <span class="font-mono">{{ $leave->request_number }}</span>
            </h2>
            <a href="{{ route('leave.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('status'))
                <div class="px-4 py-3 bg-green-50 border border-green-200 text-green-800 rounded-md text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-md bg-red-50 border border-red-200 p-4">
                    <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Detail pengajuan --}}
            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wider">Informasi Pengajuan</h3>
                    <x-status-badge :state="$leave->status" />
                </div>
                <dl class="divide-y divide-gray-100">
                    <div class="px-6 py-3 grid grid-cols-3 gap-4">
                        <dt class="text-sm text-gray-500">Pemohon</dt>
                        <dd class="col-span-2 text-sm text-gray-900">{{ $leave->user->name }}</dd>
                    </div>
                    <div class="px-6 py-3 grid grid-cols-3 gap-4">
                        <dt class="text-sm text-gray-500">Jenis Cuti</dt>
                        <dd class="col-span-2 text-sm text-gray-900">{{ $leave->leaveType->name }}</dd>
                    </div>
                    <div class="px-6 py-3 grid grid-cols-3 gap-4">
                        <dt class="text-sm text-gray-500">Periode</dt>
                        <dd class="col-span-2 text-sm text-gray-900">
                            {{ $leave->start_date->isoFormat('D MMM YYYY') }} – {{ $leave->end_date->isoFormat('D MMM YYYY') }}
                            <span class="ml-1 text-gray-500">({{ $leave->total_days }} hari kerja)</span>
                        </dd>
                    </div>
                    <div class="px-6 py-3 grid grid-cols-3 gap-4">
                        <dt class="text-sm text-gray-500">Alasan</dt>
                        <dd class="col-span-2 text-sm text-gray-900 whitespace-pre-wrap">{{ $leave->reason }}</dd>
                    </div>
                    @if($leave->attachment_path)
                        <div class="px-6 py-3 grid grid-cols-3 gap-4">
                            <dt class="text-sm text-gray-500">Lampiran</dt>
                            <dd class="col-span-2 text-sm">
                                <a href="{{ \Illuminate\Support\Facades\Storage::url($leave->attachment_path) }}"
                                   target="_blank"
                                   class="text-indigo-600 hover:text-indigo-900 underline">
                                    Lihat dokumen
                                </a>
                            </dd>
                        </div>
                    @endif
                    <div class="px-6 py-3 grid grid-cols-3 gap-4">
                        <dt class="text-sm text-gray-500">Diajukan</dt>
                        <dd class="col-span-2 text-sm text-gray-900">
                            {{ $leave->submitted_at?->isoFormat('D MMM YYYY, HH:mm') ?? '-' }}
                        </dd>
                    </div>
                    @if($leave->decided_at)
                        <div class="px-6 py-3 grid grid-cols-3 gap-4">
                            <dt class="text-sm text-gray-500">Diputuskan</dt>
                            <dd class="col-span-2 text-sm text-gray-900">
                                {{ $leave->decided_at->isoFormat('D MMM YYYY, HH:mm') }}
                                @if($leave->currentApprover)
                                    <span class="text-gray-500">oleh {{ $leave->currentApprover->name }}</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Panel keputusan (hanya tampil jika canDecide) --}}
            @if($canDecide)
                <div class="bg-white shadow-sm rounded-lg overflow-hidden"
                     x-data="{ decision: 'approve' }">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wider">Keputusan</h3>
                    </div>
                    <div class="p-6">
                        <form method="POST"
                              :action="decision === 'approve' ? '{{ $approveUrl }}' : '{{ $rejectUrl }}'">
                            @csrf
                            @method('PATCH')

                            <div class="flex gap-6 mb-5">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" value="approve" x-model="decision"
                                           class="text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-sm font-medium text-gray-700">Setujui</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" value="reject" x-model="decision"
                                           class="text-red-600 focus:ring-red-500">
                                    <span class="text-sm font-medium text-gray-700">Tolak</span>
                                </label>
                            </div>

                            <div class="mb-5">
                                <label for="note" class="block text-sm font-medium text-gray-700 mb-1">
                                    Catatan
                                    <span x-show="decision === 'reject'" class="text-red-500">*</span>
                                    <span x-show="decision === 'approve'" class="text-gray-400">(opsional)</span>
                                </label>
                                <textarea id="note" name="note" rows="3"
                                          :required="decision === 'reject'"
                                          class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                          placeholder="Tambahkan catatan..."></textarea>
                            </div>

                            <button type="submit"
                                    class="px-5 py-2 text-white text-sm font-medium rounded-md transition"
                                    :class="decision === 'approve' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700'">
                                <span x-text="decision === 'approve' ? 'Setujui Pengajuan' : 'Tolak Pengajuan'"></span>
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            {{-- Tombol batalkan (hanya untuk pemilik, status masih pending) --}}
            @if($canCancel)
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wider mb-4">Batalkan Pengajuan</h3>
                    <form method="POST" action="{{ route('leave.cancel', $leave) }}"
                          onsubmit="return confirm('Yakin ingin membatalkan pengajuan ini?')">
                        @csrf
                        @method('PATCH')
                        <div class="mb-4">
                            <label for="cancel_note" class="block text-sm font-medium text-gray-700 mb-1">Alasan pembatalan</label>
                            <textarea id="cancel_note" name="note" rows="2"
                                      class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                      placeholder="Opsional..."></textarea>
                        </div>
                        <button type="submit"
                                class="px-5 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-200 border border-gray-300 transition">
                            Batalkan Pengajuan
                        </button>
                    </form>
                </div>
            @endif

            {{-- Timeline audit --}}
            @if($leave->approvals->isNotEmpty())
                <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wider">Riwayat Aktivitas</h3>
                    </div>
                    <ul class="divide-y divide-gray-100">
                        @foreach($leave->approvals as $approval)
                            @php
                                $verb = $verbMap[$approval->action->value] ?? $approval->action->value;
                            @endphp
                            <li class="px-6 py-4">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="text-sm text-gray-900">
                                        <span class="font-medium">{{ $approval->actor->name }}</span>
                                        {{ $verb }}
                                        @if($approval->step)
                                            <span class="text-gray-500">(step: {{ $approval->step }})</span>
                                        @endif
                                        @if($approval->note)
                                            <p class="mt-1 text-gray-600 italic">"{{ $approval->note }}"</p>
                                        @endif
                                        @if(!empty($approval->metadata['deducted_days']))
                                            <p class="mt-1 text-xs text-gray-500">
                                                Kuota dipotong: {{ $approval->metadata['deducted_days'] }} hari
                                            </p>
                                        @endif
                                    </div>
                                    <time class="shrink-0 text-xs text-gray-400 whitespace-nowrap">
                                        {{ $approval->created_at->isoFormat('D MMM YYYY, HH:mm') }}
                                    </time>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
