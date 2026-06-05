<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                @if(auth()->user()->isHrAdmin())
                    Antrian Persetujuan HR
                @elseif(auth()->user()->isSupervisor())
                    Menunggu Persetujuan Anda
                @else
                    Pengajuan Cuti Saya
                @endif
            </h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('leave.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700 transition">
                    + Ajukan Cuti
                </a>
                <a href="{{ route('leave.index') }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-50 transition">
                    Cuti Saya
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if(session('status'))
                <div class="px-4 py-3 bg-green-50 border border-green-200 text-green-800 rounded-md text-sm">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                @isset($queue)
                    {{-- Mode antrian: HR atau Supervisor --}}
                    @if($queue->isEmpty())
                        <p class="p-12 text-center text-gray-500 text-sm">Tidak ada pengajuan yang perlu ditindaklanjuti.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nomor</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pemohon</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hari</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3"></th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($queue as $req)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-900">{{ $req->request_number }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $req->user->name }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $req->leaveType->name }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                {{ $req->start_date->isoFormat('D MMM') }} – {{ $req->end_date->isoFormat('D MMM') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $req->total_days }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap"><x-status-badge :state="$req->status" /></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                                <a href="{{ route('leave.show', $req) }}" class="text-indigo-600 hover:text-indigo-900 font-medium">Tinjau →</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($queue->hasPages())
                            <div class="px-6 py-4 border-t border-gray-200">{{ $queue->links() }}</div>
                        @endif
                    @endif
                @else
                    {{-- Mode staff --}}
                    @if($requests->isEmpty())
                        <div class="p-12 text-center">
                            <p class="text-gray-500 text-sm mb-4">Belum ada pengajuan cuti.</p>
                            <a href="{{ route('leave.create') }}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">Ajukan sekarang →</a>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nomor</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hari</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3"></th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($requests as $req)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-900">{{ $req->request_number }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $req->leaveType->name }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                                {{ $req->start_date->isoFormat('D MMM') }} – {{ $req->end_date->isoFormat('D MMM') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $req->total_days }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap"><x-status-badge :state="$req->status" /></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                                <a href="{{ route('leave.show', $req) }}" class="text-indigo-600 hover:text-indigo-900 font-medium">Detail →</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($requests->hasPages())
                            <div class="px-6 py-4 border-t border-gray-200">{{ $requests->links() }}</div>
                        @endif
                    @endif
                @endisset
            </div>

        </div>
    </div>
</x-app-layout>
