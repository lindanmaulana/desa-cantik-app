<x-layouts.dashboard>
    @php
        $validGrowthCount = array_sum(array_column($analysis['health_rows'], 'assessed'));
        $growthCounts = [
            'Sangat pendek menurut acuan' => array_sum(array_column($analysis['health_rows'], 'severely_stunted')),
            'Pendek menurut acuan' => array_sum(array_column($analysis['health_rows'], 'stunted')),
            'Dalam rentang acuan' => array_sum(array_column($analysis['health_rows'], 'not_stunted')),
            'Tinggi di atas acuan' => array_sum(array_column($analysis['health_rows'], 'tall')),
        ];
        $belowReferenceCount = array_sum(array_column($analysis['health_rows'], 'severely_stunted'))
            + array_sum(array_column($analysis['health_rows'], 'stunted'));
        $unassessableGrowthCount = array_sum(array_column($analysis['health_rows'], 'not_assessable'))
            + array_sum(array_column($analysis['health_rows'], 'implausible'));
    @endphp
    <div class="px-4 space-y-6 sm:px-6 max-md:px-2">
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-primary to-emerald-500 p-6 text-white shadow-lg sm:p-8">
            <div class="relative z-10 flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div class="max-w-3xl space-y-3">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-2 text-xs font-bold tracking-wide">
                        <x-heroicon-o-chart-bar-square class="h-4 w-4 text-amber-300" />
                        RINGKASAN UNTUK PEMERINTAH DESA
                    </span>
                    <h1 class="text-2xl font-bold tracking-tight sm:text-4xl">
                        Analisis Ringkasan Wilayah {{ $villageSettings->village_name ?? 'Desa' }}
                    </h1>
                    <p class="max-w-2xl text-sm leading-relaxed text-white/90 sm:text-base">
                        Gambaran data wilayah dan catatan pertumbuhan anak.
                    </p>
                    <p class="text-xs text-white/75">Diperbarui {{ now()->format('d/m/Y H:i') }}</p>
                </div>
                <a href="{{ route('dashboard.statistics.algorithms') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-white px-5 py-3 text-sm font-bold text-slate-900 shadow transition hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-primary">
                    <x-heroicon-o-arrow-path class="h-5 w-5" />
                    Perbarui Ringkasan
                </a>
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-3" aria-label="Angka ringkasan">
            <article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-slate-500">Wilayah tercatat</p>
                    <span class="rounded-xl bg-blue-50 p-2 text-blue-700"><x-heroicon-o-map class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-3xl font-bold text-slate-900">{{ count($analysis['territories']) }}</p>
                <p class="mt-1 text-xs text-slate-500">RT/RW dalam ringkasan ini</p>
            </article>
            <article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-slate-500">Pola wilayah ditemukan</p>
                    <span class="rounded-xl bg-emerald-50 p-2 text-emerald-700"><x-heroicon-o-squares-2x2 class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-3xl font-bold text-slate-900">{{ $analysis['clustering']['available'] ? $analysis['clustering']['cluster_count'] : '—' }}</p>
                <p class="mt-1 text-xs text-slate-500">Berdasarkan jenis data yang lengkap</p>
            </article>
            <article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-slate-500">Pengukuran anak dapat diringkas</p>
                    <span class="rounded-xl bg-amber-50 p-2 text-amber-700"><x-heroicon-o-heart class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-3xl font-bold text-slate-900">{{ $validGrowthCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Catatan yang bisa dihitung</p>
            </article>
        </section>

        <section class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="report-title">
            <div class="flex items-start gap-4">
                <div class="rounded-xl bg-teal-100 p-3 text-teal-700"><x-heroicon-o-document-text class="h-6 w-6" /></div>
                <div>
                    <h2 id="report-title" class="text-xl font-bold text-slate-900">Pola Data Antarwilayah</h2>
                    <p class="mt-1 text-sm text-slate-600">Wilayah dengan pola data yang mirip ditampilkan bersama. Kelompok ini bukan peringkat.</p>
                </div>
            </div>

            @unless ($analysis['clustering']['available'])
                <div class="mt-5 rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-950" role="status">
                    {{ $analysis['clustering']['message'] }}
                </div>
            @else
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    @foreach ($analysis['cluster_profiles'] as $profile)
                        <article class="rounded-2xl border border-slate-200 bg-gradient-to-br from-white to-slate-50 p-5">
                            <div class="flex items-start gap-3">
                                <span class="rounded-xl bg-primary/10 p-2 text-primary"><x-heroicon-o-sparkles class="h-5 w-5" /></span>
                                <div class="min-w-0">
                                    <h3 class="font-bold leading-snug text-slate-900">Pola: {{ $profile['label'] }}</h3>
                                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                        Wilayah:
                                        <span class="font-semibold text-slate-800">{{ implode(', ', $profile['territories']) }}</span>.
                                    </p>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endunless
        </section>

        <section class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="growth-title">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                <div class="flex items-start gap-4">
                    <div class="rounded-xl bg-rose-100 p-3 text-rose-700"><x-heroicon-o-heart class="h-6 w-6" /></div>
                    <div>
                        <h2 id="growth-title" class="text-xl font-bold text-slate-900">Ringkasan Pengukuran Pertumbuhan Anak</h2>
                        <p class="mt-1 max-w-3xl text-sm text-slate-600">Perkiraan tinggi anak dari catatan terbaru. Ini bukan diagnosis dan tidak mengubah catatan status petugas.</p>
                    </div>
                </div>
            </div>
            <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($growthCounts as $label => $count)
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold text-slate-500">{{ $label }}</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ $count }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-6 border-t border-slate-100 pt-5">
                <h3 class="text-base font-bold text-slate-900">Ringkasan hasil menurut RT/RW</h3>
                <p class="mt-1 text-sm text-slate-600">
                    Angka berikut merangkum catatan pengukuran terbaru yang tersedia, bukan seluruh anak yang tinggal di RT tersebut. Sistem membandingkan tinggi/panjang dengan acuan umur dan jenis kelamin; hasil ini bukan diagnosis.
                </p>

                @if ($validGrowthCount > 0)
                    <p class="mt-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
                        Secara keseluruhan: {{ $belowReferenceCount }} catatan di bawah acuan, {{ $growthCounts['Dalam rentang acuan'] }} dalam rentang, dan {{ $growthCounts['Tinggi di atas acuan'] }} di atas acuan, dari {{ $validGrowthCount }} catatan yang dapat dihitung.
                    </p>
                @else
                    <p class="mt-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-600" role="status">Belum ada catatan pengukuran yang dapat dihitung.</p>
                @endif

                @if ($unassessableGrowthCount > 0)
                    <p class="mt-3 text-sm text-slate-600">
                        Ada {{ array_sum(array_column($analysis['health_rows'], 'not_assessable')) }} catatan yang belum dapat dinilai dan {{ array_sum(array_column($analysis['health_rows'], 'implausible')) }} catatan di luar batas kewajaran.
                    </p>
                @endif

                <details class="group mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 p-4 sm:p-5">
                        <span>
                            <span class="block text-base font-bold text-slate-900">Lihat Detail</span>
                            <span class="mt-1 block text-sm text-slate-500">Ringkasan catatan pengukuran untuk setiap RT/RW.</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-2 rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 group-open:bg-slate-100">
                            <span class="group-open:hidden">Lihat detail</span>
                            <span class="hidden group-open:inline">Tutup detail</span>
                            <x-heroicon-o-chevron-down class="h-5 w-5 transition-transform group-open:rotate-180" />
                        </span>
                    </summary>
                    <div class="grid gap-3 border-t border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-3">
                        @forelse ($analysis['health_rows'] as $row)
                            @php
                                $belowCount = $row['severely_stunted'] + $row['stunted'];
                                $unassessedCount = $row['not_assessable'] + $row['implausible'];
                            @endphp
                            <article class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                <h4 class="font-semibold text-slate-900">{{ $row['label'] }}</h4>
                                @if ($row['assessed'] > 0)
                                    <p class="mt-2 text-sm text-slate-700">Catatan yang dapat dinilai: <strong>{{ $row['assessed'] }}</strong></p>
                                    <ul class="mt-2 space-y-1 text-sm text-slate-600">
                                        <li>Di bawah acuan: <strong>{{ $belowCount }}</strong></li>
                                        <li>Dalam rentang acuan: <strong>{{ $row['not_stunted'] }}</strong></li>
                                        <li>Di atas acuan: <strong>{{ $row['tall'] }}</strong></li>
                                    </ul>
                                @elseif ($unassessedCount > 0)
                                    <p class="mt-2 text-sm text-slate-600">Belum ada catatan yang dapat dinilai.</p>
                                @else
                                    <p class="mt-2 text-sm text-slate-600">Belum ada catatan pengukuran.</p>
                                @endif
                                @if ($unassessedCount > 0)
                                    <p class="mt-2 text-xs text-slate-500">
                                        Belum dapat dinilai: {{ $row['not_assessable'] }}; di luar batas kewajaran: {{ $row['implausible'] }}.
                                    </p>
                                @endif
                            </article>
                        @empty
                            <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Belum ada data RT/RW untuk diringkas.</p>
                        @endforelse
                    </div>
                </details>
            </div>
        </section>

        <details class="group overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 p-5 sm:p-6">
                <span>
                    <span class="block text-lg font-bold text-slate-900">Lihat Tabel Angka</span>
                    <span class="mt-1 block text-sm text-slate-500">Buka data rinci per RT/RW dan keterangan kelengkapan data.</span>
                </span>
                <span class="flex shrink-0 items-center gap-2 rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 group-open:bg-slate-100">
                    <span class="group-open:hidden">Lihat tabel</span>
                    <span class="hidden group-open:inline">Tutup tabel</span>
                    <x-heroicon-o-chevron-down class="h-5 w-5 transition-transform group-open:rotate-180" />
                </span>
            </summary>
            <div class="space-y-6 border-t border-slate-100 p-5 sm:p-6">
                <div class="overflow-x-auto rounded-2xl border border-slate-200">
                    <table class="min-w-full text-sm divide-y divide-gray-200">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Wilayah</th>
                                @foreach ($analysis['feature_labels'] as $key => $label)
                                    <th class="px-4 py-3">{{ $label }}</th>
                                @endforeach
                                <th class="px-4 py-3">Ciri pola</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($analysis['territories'] as $territory)
                                <tr>
                                    <th class="whitespace-nowrap px-4 py-3 text-left font-semibold text-slate-800">{{ $territory['label'] }}</th>
                                    @foreach ($analysis['feature_labels'] as $key => $label)
                                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                            {{ $territory['features'][$key] === null ? 'Belum ada data' : number_format($territory['features'][$key], 3, ',', '.') }}
                                        </td>
                                    @endforeach
                                    <td class="min-w-56 px-4 py-3 text-slate-700">{{ $territory['cluster_label'] ?? 'Belum dikelompokkan' }}</td>
                                </tr>
                            @empty
                                <tr><td class="px-4 py-6 text-center text-slate-500" colspan="{{ count($analysis['feature_labels']) + 2 }}">Belum ada data wilayah.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>
                    <h3 class="mb-3 text-base font-bold text-slate-900">Kelengkapan data</h3>
                    <div class="overflow-x-auto rounded-2xl border border-slate-200">
                        <table class="min-w-full text-sm divide-y divide-gray-200">
                            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr><th class="px-4 py-3">Jenis data</th><th class="px-4 py-3">Wilayah dengan data</th><th class="px-4 py-3">Penggunaan</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($analysis['feature_coverage'] as $key => $feature)
                                    @php
                                        $used = array_key_exists($key, $analysis['clustering']['feature_labels']);
                                        $exclusion = $analysis['clustering']['excluded_features'][$key] ?? null;
                                    @endphp
                                    <tr>
                                        <th class="px-4 py-3 text-left font-medium text-slate-800">{{ $feature['label'] }}</th>
                                        <td class="px-4 py-3 text-slate-700">{{ $feature['available_territories'] }} / {{ $feature['total_territories'] }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $used ? 'Dipakai untuk membandingkan' : ($exclusion ?? 'Belum bisa dipakai') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">{{ $analysis['infrastructure_note'] }}</p>
                </div>

                <div>
                    <h3 class="mb-3 text-base font-bold text-slate-900">Rincian pengukuran anak per wilayah</h3>
                    <div class="overflow-x-auto rounded-2xl border border-slate-200">
                        <table class="min-w-full text-sm divide-y divide-gray-200">
                            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Wilayah</th>
                                    <th class="px-4 py-3">Bisa dihitung</th>
                                    <th class="px-4 py-3">Sangat pendek</th>
                                    <th class="px-4 py-3">Pendek</th>
                                    <th class="px-4 py-3">Dalam rentang</th>
                                    <th class="px-4 py-3">Tinggi di atas acuan</th>
                                    <th class="px-4 py-3">Belum dapat dihitung</th>
                                    <th class="px-4 py-3">Perlu diperiksa</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($analysis['health_rows'] as $row)
                                    <tr>
                                        <th class="whitespace-nowrap px-4 py-3 text-left font-medium text-slate-800">{{ $row['label'] }}</th>
                                        <td class="px-4 py-3">{{ $row['assessed'] }}</td>
                                        <td class="px-4 py-3">{{ $row['severely_stunted'] }}</td>
                                        <td class="px-4 py-3">{{ $row['stunted'] }}</td>
                                        <td class="px-4 py-3">{{ $row['not_stunted'] }}</td>
                                        <td class="px-4 py-3">{{ $row['tall'] }}</td>
                                        <td class="px-4 py-3">{{ $row['not_assessable'] }}</td>
                                        <td class="px-4 py-3">{{ $row['implausible'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="px-4 py-6 text-center text-slate-500" colspan="8">Belum ada catatan pengukuran tinggi anak.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </details>
    </div>
</x-layouts.dashboard>
