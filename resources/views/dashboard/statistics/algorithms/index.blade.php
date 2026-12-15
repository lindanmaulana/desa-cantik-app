<x-layouts.dashboard>
    <div class="px-4 space-y-6 sm:px-6 max-md:px-2">
        <div class="flex items-center gap-3 pb-4 mb-6 border-b sm:gap-4 sm:pb-6 border-textTertiary/30">
            <x-bx-line-chart class="p-2 rounded-md sm:p-3 size-10 sm:size-12 bg-primary/10 text-primary shrink-0" />
            <div>
                <h1 class="text-lg font-bold sm:text-xl text-textPrimary">Ringkasan Data Wilayah</h1>
                <p class="text-sm sm:text-base text-textSecondary">Gambaran wilayah dan perkiraan pertumbuhan anak dari data yang tersedia</p>
            </div>
        </div>

        <div class="p-4 text-sm border rounded-xl border-amber-200 bg-amber-50 text-amber-950" role="note">
            Ringkasan ini membantu melihat pola data, bukan menentukan diagnosis kesehatan atau keputusan otomatis. Perkiraan pertumbuhan anak dihitung dari catatan tinggi/panjang dan umur dengan acuan WHO; hasilnya bisa berbeda dari aplikasi WHO. Pengelompokan hanya memakai data yang tersedia di semua wilayah. Data yang kosong tidak ditebak.
        </div>

        <section class="grid gap-4 sm:grid-cols-3" aria-label="Ringkasan data wilayah">
            <div class="p-4 bg-white border border-gray-100 shadow-sm rounded-2xl">
                <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Wilayah dalam ringkasan</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ count($analysis['territories']) }}</p>
            </div>
            <div class="p-4 bg-white border border-gray-100 shadow-sm rounded-2xl">
                <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Anak dengan pengukuran yang bisa dihitung</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ array_sum(array_column($analysis['health_rows'], 'assessed')) }}</p>
            </div>
            <div class="p-4 bg-white border border-gray-100 shadow-sm rounded-2xl">
                <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Jenis data untuk membandingkan wilayah</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ count($analysis['clustering']['feature_keys']) }}</p>
            </div>
        </section>

        <section class="p-4 space-y-4 bg-white border border-gray-100 shadow-sm sm:p-6 rounded-2xl" aria-labelledby="grouping-title">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                <div>
                    <h2 id="grouping-title" class="text-base font-bold text-gray-900">Pengelompokan Wilayah</h2>
                    <p class="text-sm text-gray-500">Wilayah dengan pola data serupa dikelompokkan bersama. Perbandingan memakai data kependudukan, pendidikan, bantuan sosial, kondisi rumah, kesehatan, dan UMKM yang tersedia.</p>
                </div>
                @if ($analysis['clustering']['available'])
                    <div class="text-sm text-gray-600">
                        {{ $analysis['clustering']['territory_count'] }} wilayah,
                        terbagi menjadi {{ $analysis['clustering']['cluster_count'] }} kelompok
                    </div>
                @endif
            </div>

            @unless ($analysis['clustering']['available'])
                <div class="p-4 text-sm border rounded-xl border-sky-200 bg-sky-50 text-sky-950" role="status">
                    {{ $analysis['clustering']['message'] }}
                </div>
            @else
                <p class="text-xs text-gray-500">Kelompok dibuat berdasarkan kemiripan data yang tersedia. Kelompok ini bukan penilaian baik atau buruk.</p>
            @endunless

            <div class="overflow-x-auto border rounded-xl">
                <table class="min-w-full text-sm divide-y divide-gray-200">
                    <thead class="text-xs text-left text-gray-500 uppercase bg-gray-50">
                        <tr>
                            <th class="px-4 py-3">Wilayah</th>
                            @foreach ($analysis['feature_labels'] as $key => $label)
                                <th class="px-4 py-3">{{ $label }}</th>
                            @endforeach
                            <th class="px-4 py-3">Kelompok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($analysis['territories'] as $territory)
                            <tr>
                                <th class="px-4 py-3 font-medium text-left text-gray-800 whitespace-nowrap">{{ $territory['label'] }}</th>
                                @foreach ($analysis['feature_labels'] as $key => $label)
                                    <td class="px-4 py-3 text-gray-700 whitespace-nowrap">
                                        {{ $territory['features'][$key] === null ? '-' : number_format($territory['features'][$key], 3, ',', '.') }}
                                    </td>
                                @endforeach
                                <td class="px-4 py-3 font-semibold text-gray-800 whitespace-nowrap">
                                    {{ $territory['cluster'] ? 'Kelompok ' . $territory['cluster'] : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td class="px-4 py-6 text-center text-gray-500" colspan="{{ count($analysis['feature_labels']) + 2 }}">Belum ada data wilayah.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="space-y-2">
                <h3 class="text-sm font-semibold text-gray-800">Data yang digunakan</h3>
                <div class="overflow-x-auto border rounded-xl">
                    <table class="min-w-full text-sm divide-y divide-gray-200">
                        <thead class="text-xs text-left text-gray-500 uppercase bg-gray-50">
                            <tr><th class="px-4 py-3">Jenis data</th><th class="px-4 py-3">Wilayah dengan data</th><th class="px-4 py-3">Keterangan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($analysis['feature_coverage'] as $key => $feature)
                                @php
                                    $used = array_key_exists($key, $analysis['clustering']['feature_labels']);
                                    $exclusion = $analysis['clustering']['excluded_features'][$key] ?? null;
                                @endphp
                                <tr>
                                    <th class="px-4 py-3 font-medium text-left text-gray-800">{{ $feature['label'] }}</th>
                                    <td class="px-4 py-3 text-gray-700">{{ $feature['available_territories'] }} / {{ $feature['total_territories'] }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $used ? 'Dipakai untuk membandingkan' : ($exclusion ?? 'Belum bisa dipakai') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-gray-500">{{ $analysis['infrastructure_note'] }}</p>
            </div>
        </section>

        <section class="p-4 space-y-4 bg-white border border-gray-100 shadow-sm sm:p-6 rounded-2xl" aria-labelledby="haz-title">
            <div>
                <h2 id="haz-title" class="text-base font-bold text-gray-900">Perkiraan Tinggi Anak Menurut Umur</h2>
                <p class="text-sm text-gray-500">Menampilkan catatan terbaru untuk setiap anak. Hasil ini hanya perkiraan dan tidak mengubah status stunting yang dicatat petugas.</p>
            </div>
            <div class="overflow-x-auto border rounded-xl">
                <table class="min-w-full text-sm divide-y divide-gray-200">
                    <thead class="text-xs text-left text-gray-500 uppercase bg-gray-50">
                        <tr>
                            <th class="px-4 py-3">Wilayah</th>
                            <th class="px-4 py-3">Bisa dihitung</th>
                            <th class="px-4 py-3">Perkiraan sangat pendek</th>
                            <th class="px-4 py-3">Perkiraan pendek</th>
                            <th class="px-4 py-3">Tinggi sesuai acuan umur</th>
                            <th class="px-4 py-3">Tidak dapat dihitung</th>
                            <th class="px-4 py-3">Pengukuran perlu diperiksa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($analysis['health_rows'] as $row)
                            <tr>
                                <th class="px-4 py-3 font-medium text-left text-gray-800 whitespace-nowrap">{{ $row['label'] }}</th>
                                <td class="px-4 py-3">{{ $row['assessed'] }}</td>
                                <td class="px-4 py-3">{{ $row['severely_stunted'] }}</td>
                                <td class="px-4 py-3">{{ $row['stunted'] }}</td>
                                <td class="px-4 py-3">{{ $row['not_stunted'] }}</td>
                                <td class="px-4 py-3">{{ $row['not_assessable'] }}</td>
                                <td class="px-4 py-3">{{ $row['implausible'] }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-4 py-6 text-center text-gray-500" colspan="7">Belum ada catatan pengukuran tinggi anak.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.dashboard>
