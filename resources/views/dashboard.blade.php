@extends('layouts.master')

@section('title', 'Dashboard')

@section('content')
    @php
        $maxMovement = max(1, max(array_merge($stockOut, $returns)));
        $maxRequests = max($requestTrend ?: [0]);
        $periodNames = ['day' => 'Per hari', 'week' => 'Per minggu', 'month' => 'Per bulan'];
        $approvalNames = [
            'all' => 'Semua status',
            'draft' => 'Draft',
            'submitted' => 'Menunggu persetujuan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
        ];
    @endphp

    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col gap-4">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Dashboard</h1>
                    <p class="mt-1 text-sm text-gray-500">Ringkasan stok dan servis untuk {{ $periodLabel }}.</p>
                </div>

                <form method="GET" action="{{ route('dashboard') }}"
                    class="grid w-full grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-4">
                    <div>
                        <label for="period" class="mb-1 block text-xs font-medium text-gray-600">Periode</label>
                        <select id="period" name="period"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900">
                            @foreach ($periodNames as $value => $label)
                                <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="date" class="mb-1 block text-xs font-medium text-gray-600">Tanggal acuan</label>
                        <input id="date" name="date" type="date" value="{{ $selectedDate }}"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900">
                    </div>
                    <div>
                        <label for="approval" class="mb-1 block text-xs font-medium text-gray-600">Status approval work order</label>
                        <select id="approval" name="approval"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900">
                            @foreach ($approvalNames as $value => $label)
                                <option value="{{ $value }}" @selected($approval === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end justify-end gap-2">
                        <a href="{{ route('dashboard') }}"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
                        <button type="submit"
                            class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">Terapkan</button>
                    </div>
                </form>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            <p class="mb-3 text-sm text-gray-500">Data unit berserial menunjukkan kondisi saat ini. Pergerakan, work order, dan pengajuan mengikuti periode terpilih. retur hanya catatan laporan dan tidak menambah stok.</p>

            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Total item</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ number_format($inventory->total_items) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Jenis suku cadang terdaftar</p>
                </article>
                <article class="rounded-xl border border-teal-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-teal-700">Unit berserial</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ number_format($serializedUnits) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Unit dengan nomor seri yang tercatat</p>
                </article>
                <article class="rounded-xl border border-amber-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-amber-700">Unit serial tersedia</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ number_format($availableUnits) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Unit serial berstatus tersedia</p>
                </article>
                <article class="rounded-xl border border-teal-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-blue-700">Retur tercatat</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ number_format($returnTotal) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Catatan retur; tidak mengubah stok</p>
                </article>
                <article class="rounded-xl border border-orange-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-orange-700">Penggunaan WO</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ number_format($stockOutTotal) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Suku cadang pada WO selesai</p>
                </article>
                <article class="rounded-xl border border-blue-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-blue-700">Pengajuan servis</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ number_format($requestCount) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Sesuai periode dan status yang dipilih</p>
                </article>
                <article class="rounded-xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-emerald-700">WO menunggu approval</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ number_format($pendingApprovals) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Work order berstatus submitted</p>
                </article>
                <article class="rounded-xl border border-violet-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-violet-700">WO disetujui</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ number_format($approvedWorkOrders) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Work order berstatus approved</p>
                </article>
                <article class="rounded-xl border border-sky-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-sky-700">Servis selesai</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ number_format($completedServices) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Status dari pengajuan servis</p>
                </article>
                <article class="rounded-xl border border-violet-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-violet-700">Servis diproses</p>
                    <p class="mt-2 text-3xl font-semibold text-gray-900">{{ number_format($processingServices) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Pengajuan servis berstatus proses</p>
                </article>
            </div>

            <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">Penggunaan dan catatan retur</h2>
                            <p class="mt-1 text-sm text-gray-500">Jumlah unit per {{ $period === 'day' ? 'jam' : 'hari' }} · {{ $periodLabel }}</p>
                        </div>
                        <div class="flex gap-4 text-xs font-medium">
                            <span class="flex items-center gap-2 text-orange-700"><i class="h-2.5 w-2.5 rounded-sm bg-orange-500"></i>Penggunaan WO</span>
                            <span class="flex items-center gap-2 text-blue-700"><i class="h-2.5 w-2.5 rounded-sm bg-blue-500"></i>Retur tercatat</span>
                        </div>
                    </div>
                    <div class="mt-5 overflow-x-auto">
                        <div class="min-w-152">
                            <div class="flex h-48 items-end gap-1 border-b border-l border-gray-200 px-2">
                                @foreach ($labels as $index => $label)
                                    @php
                                        $outHeight = $stockOut[$index] > 0 ? max(3, ($stockOut[$index] / $maxMovement) * 176) : 2;
                                        $returnHeight = $returns[$index] > 0 ? max(3, ($returns[$index] / $maxMovement) * 176) : 2;
                                        $showLabel = $period === 'day' ? ($index % 4 === 0) : ($period === 'week' || $index % 4 === 0 || $loop->last);
                                    @endphp
                                    <div class="flex h-full min-w-0 flex-1 flex-col justify-end" title="{{ $label }}: penggunaan {{ number_format($stockOut[$index]) }}, retur tercatat {{ number_format($returns[$index]) }}">
                                        <div class="flex h-44 items-end justify-center gap-0.5">
                                            <span class="w-1/2 max-w-3 rounded-t bg-orange-500" style="height: {{ $outHeight }}px"></span>
                                            <span class="w-1/2 max-w-3 rounded-t bg-blue-500" style="height: {{ $returnHeight }}px"></span>
                                        </div>
                                        <span class="h-5 pt-1 text-center text-[10px] text-gray-500">{{ $showLabel ? $label : '' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <p class="sr-only">Total penggunaan work order {{ number_format($stockOutTotal) }} unit dan catatan retur {{ number_format($returnTotal) }} unit.</p>
                </section>

                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">Tren pengajuan servis</h2>
                            <p class="mt-1 text-sm text-gray-500">Jumlah pengajuan per {{ $period === 'day' ? 'jam' : 'hari' }} · {{ $periodLabel }}</p>
                        </div>
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">{{ $approvalNames[(string) $approval] ?? $approvalNames['all'] }}</span>
                    </div>
                    <div class="mt-5 overflow-x-auto">
                        <div class="min-w-152">
                            <svg viewBox="0 0 1000 220" role="img" aria-label="Grafik tren pengajuan servis"
                                class="h-48 w-full overflow-visible">
                                <line x1="20" y1="180" x2="980" y2="180" stroke="#e5e7eb" stroke-width="2" />
                                <line x1="20" y1="105" x2="980" y2="105" stroke="#f3f4f6" stroke-width="2" />
                                <line x1="20" y1="30" x2="980" y2="30" stroke="#f3f4f6" stroke-width="2" />
                                <polyline points="{{ $chartPoints['requests'] }}" fill="none" stroke="#2563eb" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
                                @foreach ($requestTrend as $index => $value)
                                    @php
                                        $lastIndex = max(1, count($requestTrend) - 1);
                                        $pointX = 20 + ($index / $lastIndex * 960);
                                        $pointY = 180 - ($maxRequests > 0 ? ($value / $maxRequests * 150) : 0);
                                    @endphp
                                    <circle cx="{{ $pointX }}" cy="{{ $pointY }}" r="4" fill="#2563eb">
                                        <title>{{ $labels[$index] }}: {{ number_format($value) }} pengajuan</title>
                                    </circle>
                                @endforeach
                            </svg>
                            <div class="-mt-1 flex justify-between px-1 text-[10px] text-gray-500">
                                @foreach ($labels as $index => $label)
                                    @php($showLabel = $period === 'day' ? ($index % 4 === 0) : ($period === 'week' || $index % 4 === 0 || $loop->last))
                                    <span>{{ $showLabel ? $label : '' }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <p class="sr-only">Total {{ number_format($requestCount) }} pengajuan servis pada filter terpilih.</p>
                </section>
            </div>
        </div>
    </section>
@endsection
