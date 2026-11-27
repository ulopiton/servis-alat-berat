<form method="POST"
    action="{{ $serviceRequest ? route('pengajuan.update', $serviceRequest->request_number) : route('pengajuan.store') }}"
    class="space-y-6">
    @csrf
    @if ($serviceRequest)
        @method('PUT')
    @elseif ($parentRequest)
        <input type="hidden" name="parent_request_number"
            value="{{ old('parent_request_number', $parentRequest->request_number) }}">
    @endif
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-semibold text-gray-900">Informasi pengajuan servis</h2>
        <p class="mt-1 text-sm text-gray-500">Catat data dari kertas pengajuan yang diserahkan mekanik.</p>
        @if (!$serviceRequest && $parentRequest)
            <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800">
                Pengajuan lanjutan dari <span class="font-semibold">{{ $parentRequest->request_number }}</span>.
                Pengajuan sebelumnya tetap tersimpan sebagai histori.
            </div>
        @endif
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="id_vehicle" class="mb-2 block text-sm font-medium text-gray-900">Plat kendaraan / nomor
                    body</label>
                <select id="id_vehicle" name="id_vehicle" required
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900">
                    <option value="">Pilih kendaraan</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id_vehicle }}" @selected((string) old('id_vehicle', $serviceRequest->id_vehicle ?? ($parentRequest->id_vehicle ?? '')) === (string) $vehicle->id_vehicle)>
                            {{ $vehicle->plat_kendaraan }} · {{ $vehicle->nomor_body }} · Driver:
                            {{ $vehicle->nama_driver ?: 'belum ditetapkan' }}
                        </option>
                    @endforeach
                </select>
                @error('id_vehicle')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @if ($vehicles->isEmpty())
                    <p class="mt-1 text-xs text-amber-700">Tidak ada kendaraan aktif yang tersedia (kendaraan dengan pengajuan servis berstatus proses tidak ditampilkan).</p>
                @endif
            </div>
            <div>
                <label for="vehicle_driver" class="mb-2 block text-sm font-medium text-gray-900">Driver
                    kendaraan</label>
                <input id="vehicle_driver" type="text" readonly aria-live="polite"
                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-700"
                    placeholder="Terisi otomatis dari kendaraan">
            </div>
            <div>
                <label for="vehicle_details" class="mb-2 block text-sm font-medium text-gray-900">Nomor body /
                    merek</label>
                <input id="vehicle_details" type="text" readonly aria-live="polite"
                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-700"
                    placeholder="Terisi otomatis dari kendaraan">
            </div>
            <div>
                <label for="last_km" class="mb-2 block text-sm font-medium text-gray-900">KM terakhir <span
                        class="font-normal text-gray-500">(opsional)</span></label>
                <input id="last_km" name="last_km" type="number" min="0"
                    value="{{ old('last_km', $serviceRequest->last_km ?? '') }}"
                    class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-900"
                    placeholder="Contoh: 45200">
                @error('last_km')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="sm:col-span-2">
                <label for="complaint" class="mb-2 block text-sm font-medium text-gray-900">Keluhan mekanik</label>
                <textarea id="complaint" name="complaint" rows="5" maxlength="5000" required
                    class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-900"
                    placeholder="Tuliskan keluhan yang tercantum pada kertas">{{ old('complaint', $serviceRequest->complaint ?? '') }}</textarea>
                @error('complaint')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>
    <div class="flex justify-end gap-3">
        @if ($insideModal ?? false)
            <button type="button" data-service-request-close
                class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-200">Batal</button>
        @else
            <a href="{{ $serviceRequest ? route('pengajuan.show', $serviceRequest->request_number) : route('pengajuan') }}"
                class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-200">Batal</a>
        @endif
        <button type="submit"
            class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-800">Simpan
        </button>
    </div>
</form>

<script nonce="{{ $cspNonce }}">
    (() => {
        const vehicleSelect = document.getElementById('id_vehicle');
        const driverField = document.getElementById('vehicle_driver');
        const detailsField = document.getElementById('vehicle_details');
        if (!vehicleSelect || !driverField || !detailsField) return;

        const endpointTemplate = @json(route('pengajuan.vehicle-details', ['vehicle' => '__VEHICLE__']));
        let activeRequest;

        async function populateVehicleFields() {
            const vehicleId = vehicleSelect.value;
            if (activeRequest) activeRequest.abort();
            driverField.value = '';
            detailsField.value = '';
            driverField.placeholder = 'Terisi otomatis dari kendaraan';
            detailsField.placeholder = 'Terisi otomatis dari kendaraan';
            if (!vehicleId) return;

            activeRequest = new AbortController();
            driverField.placeholder = 'Memuat data kendaraan…';
            detailsField.placeholder = 'Memuat data kendaraan…';
            try {
                const response = await fetch(endpointTemplate.replace('__VEHICLE__', encodeURIComponent(
                    vehicleId)), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: activeRequest.signal,
                });
                if (!response.ok) throw new Error('Gagal memuat data kendaraan.');
                const data = await response.json();
                if (vehicleSelect.value !== vehicleId) return;
                driverField.value = data.nama_driver || 'Belum ditetapkan';
                detailsField.value = [data.nomor_body, data.merek_kendaraan].filter(Boolean).join(' · ');
                driverField.placeholder = 'Terisi otomatis dari kendaraan';
                detailsField.placeholder = 'Terisi otomatis dari kendaraan';
            } catch (error) {
                if (error.name !== 'AbortError') {
                    driverField.placeholder = 'Data kendaraan tidak dapat dimuat';
                    detailsField.placeholder = 'Data kendaraan tidak dapat dimuat';
                }
            }
        }

        vehicleSelect.addEventListener('change', populateVehicleFields);
        if (vehicleSelect.value) populateVehicleFields();
    })();
</script>
