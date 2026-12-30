{{-- Placeholder shown while the next page is loading slowly (resources/js/app.js). --}}
<div data-page-skeleton hidden role="status" class="flex flex-1 flex-col">
    <span class="sr-only">Memuat halaman…</span>

    <section class="flex-1 bg-gray-100 p-4 sm:p-5" aria-hidden="true">
        <div data-skeleton-pattern="^/dashboard$" hidden class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="skeleton h-7 w-40"></div>
            <div class="skeleton mt-3 h-4 w-72 max-w-full"></div>

            <div class="my-6 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-4">
                @for ($i = 0; $i < 4; $i++)
                    <div>
                        <div class="skeleton mb-2 h-3 w-24"></div>
                        <div class="skeleton h-10"></div>
                    </div>
                @endfor
            </div>

            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @for ($i = 0; $i < 4; $i++)
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="skeleton h-4 w-32"></div>
                        <div class="skeleton mt-4 h-8 w-16"></div>
                        <div class="skeleton mt-3 h-3 w-40 max-w-full"></div>
                    </div>
                @endfor
            </div>

            <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
                @for ($i = 0; $i < 2; $i++)
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="skeleton h-5 w-52 max-w-full"></div>
                        <div class="skeleton mt-3 h-4 w-64 max-w-full"></div>
                        <div class="skeleton mt-5 h-48"></div>
                    </div>
                @endfor
            </div>
        </div>

        <div data-skeleton-pattern="^/(users|vehicles|pengajuan)/(create|[^/]+/edit)$|^/items/[^/]+/edit$" hidden class="mx-auto max-w-3xl px-4 lg:px-12">
            <div class="skeleton h-7 w-56 max-w-full"></div>
            <div class="skeleton mt-3 h-4 w-80 max-w-full"></div>

            <div class="mt-6 space-y-5 rounded-xl border border-gray-200 bg-white shadow-sm p-6">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @for ($i = 0; $i < 6; $i++)
                        <div>
                            <div class="skeleton mb-2 h-4 w-28"></div>
                            <div class="skeleton h-10"></div>
                        </div>
                    @endfor
                    <div class="sm:col-span-2">
                        <div class="skeleton mb-2 h-4 w-28"></div>
                        <div class="skeleton h-28"></div>
                    </div>
                </div>
                <div class="flex justify-end gap-3 border-t border-gray-100 pt-4">
                    <div class="skeleton h-10 w-20"></div>
                    <div class="skeleton h-10 w-36"></div>
                </div>
            </div>
        </div>

        <div data-skeleton-pattern="^/pengajuan/(?!create$)[^/]+$|^/reports/[^/]+/detail/[^/]+$" hidden class="mx-auto max-w-5xl px-4 lg:px-12">
            <div class="skeleton h-7 w-56 max-w-full"></div>
            <div class="skeleton mt-3 h-4 w-80 max-w-full"></div>

            <div class="mt-6 rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-5 py-4">
                    <div class="skeleton h-5 w-40"></div>
                </div>
                <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
                    @for ($i = 0; $i < 6; $i++)
                        <div>
                            <div class="skeleton h-3 w-24"></div>
                            <div class="skeleton mt-2 h-4 w-48 max-w-full"></div>
                        </div>
                    @endfor
                </div>
            </div>
            <div class="mt-5 rounded-xl border border-gray-200 bg-white shadow-sm p-5">
                <div class="skeleton h-5 w-40"></div>
                <div class="skeleton mt-4 h-24"></div>
            </div>
        </div>

        <div data-skeleton-pattern="^/approvals$" hidden class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="skeleton h-7 w-56 max-w-full"></div>
            <div class="skeleton mt-3 h-4 w-80 max-w-full"></div>

            <div class="mt-6 space-y-4">
                @for ($card = 0; $card < 2; $card++)
                    <div class="rounded-xl border border-gray-200 bg-white shadow-sm p-5">
                        <div class="border-b border-gray-100 pb-4">
                            <div class="skeleton h-5 w-40"></div>
                            <div class="skeleton mt-2 h-3 w-56 max-w-full"></div>
                        </div>
                        <div class="grid gap-4 py-4 sm:grid-cols-2 lg:grid-cols-3">
                            @for ($i = 0; $i < 6; $i++)
                                <div>
                                    <div class="skeleton h-3 w-24"></div>
                                    <div class="skeleton mt-2 h-4 w-36"></div>
                                </div>
                            @endfor
                        </div>
                        <div class="border-t border-gray-100 pt-4">
                            <div class="skeleton h-16"></div>
                            <div class="mt-3 flex justify-end gap-3">
                                <div class="skeleton h-10 w-24"></div>
                                <div class="skeleton h-10 w-24"></div>
                            </div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>

        <div data-skeleton-pattern="^/permission-matrix$" hidden class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="skeleton h-7 w-56 max-w-full"></div>
            <div class="skeleton mt-3 h-4 w-80 max-w-full"></div>

            <div class="my-6 flex flex-wrap gap-2 rounded-xl border border-gray-200 bg-white shadow-sm p-4">
                @for ($i = 0; $i < 3; $i++)
                    <div class="skeleton h-9 w-28"></div>
                @endfor
            </div>
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-5 py-4">
                    <div class="skeleton h-5 w-40"></div>
                </div>
                <div class="divide-y divide-gray-100">
                    @for ($i = 0; $i < 7; $i++)
                        <div class="flex items-center justify-between gap-6 px-5 py-4">
                            <div class="skeleton h-4 w-40"></div>
                            <div class="flex gap-6 md:gap-16">
                                @for ($box = 0; $box < 4; $box++)
                                    <div class="skeleton h-5 w-5"></div>
                                @endfor
                            </div>
                        </div>
                    @endfor
                </div>
            </div>
        </div>

        <div data-skeleton-default hidden class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="skeleton h-7 w-56 max-w-full"></div>
            <div class="skeleton mt-3 h-4 w-80 max-w-full"></div>

            <div class="mt-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex gap-2 border-b border-gray-100 p-5">
                    <div class="skeleton h-10 max-w-md flex-1"></div>
                    <div class="skeleton h-10 w-20"></div>
                </div>
                <div class="divide-y divide-gray-100">
                    @for ($i = 0; $i < 8; $i++)
                        <div class="grid grid-cols-3 items-center gap-6 px-5 py-4 md:grid-cols-5">
                            <div class="skeleton h-4 w-3/4"></div>
                            <div class="skeleton h-4"></div>
                            <div class="skeleton hidden h-4 w-2/3 md:block"></div>
                            <div class="skeleton hidden h-4 w-1/2 md:block"></div>
                            <div class="skeleton h-7 w-16 justify-self-end"></div>
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </section>

    <div data-skeleton-slow hidden class="fixed inset-x-4 bottom-6 z-30 flex justify-center md:left-68">
        <div class="flex items-center gap-4 rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm text-gray-700 shadow-lg">
            <p>Koneksi internet sedang lambat, mohon tunggu…</p>
            <button type="button" data-skeleton-cancel class="btn btn-sm btn-netral">Batal</button>
        </div>
    </div>
</div>
