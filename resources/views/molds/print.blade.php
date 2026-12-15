<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Mold - {{ now()->format('d-m-Y') }}</title>
    <style>
        @page { size: A4 landscape; margin: 8mm; }

        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Inter', Arial, sans-serif; color: #0f172a; background: #f1f5f9; }

        .toolbar-print {
            position: sticky; top: 0; z-index: 10;
            display: flex; gap: 10px; align-items: center; justify-content: space-between;
            padding: 12px 24px; background: #fff; border-bottom: 1px solid #e2e6ec;
        }
        .toolbar-print .btn {
            padding: 9px 18px; border-radius: 8px; border: 1px solid #d5d9e0; background: #fff;
            font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; color: #0f172a; font-size: 14px;
        }
        .toolbar-print .btn-primary { background: #e8001c; border-color: #e8001c; color: #fff; }
        .toolbar-print small { color: #64748b; }

        .sheet { background: #fff; margin: 20px auto; padding: 8mm; width: 297mm; max-width: 100%; box-shadow: 0 1px 4px rgba(0,0,0,.12); }

        h1 { margin: 0; font-size: 20px; color: #e8001c; letter-spacing: .5px; }
        .sub  { margin: 3px 0 0; font-size: 10px; color: #666; }
        .sum  { margin: 6px 0 10px; padding-bottom: 8px; border-bottom: 2px solid #e8001c; font-size: 10px; font-weight: 700; color: #333; }

        table { width: 100%; border-collapse: collapse; font-size: 6.5px; table-layout: auto; }
        th, td { border: 1px solid #ddd; padding: 3px 3px; vertical-align: middle; word-break: break-word; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        thead th { background: #e60012; color: #fff; text-align: center; font-weight: 700; }
        tbody tr:nth-child(even) { background: #f9f9f9; }
        .c { text-align: center; }
        .b { font-weight: 700; }
        .nw { white-space: nowrap; }

        .badge { display: inline-block; padding: 2px 6px; border-radius: 999px; font-weight: 700; font-size: 6.5px; }
        .badge-expired { background: #fdecee; color: #c0001a; }
        .badge-warning { background: #fef3c7; color: #b45309; }
        .badge-normal  { background: #dcfce7; color: #15803d; }

        .foot { margin-top: 8px; font-size: 8px; color: #888; display: flex; justify-content: space-between; }

        @media print {
            body { background: #fff; }
            .toolbar-print { display: none; }
            .sheet { margin: 0; padding: 0; width: auto; box-shadow: none; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar-print">
        <div>
            <a href="{{ route('molds.index', request()->query()) }}" class="btn">&larr; Kembali</a>
            <small style="margin-left:10px;">Tips: di dialog Print pilih <b>Landscape</b>, lalu <b>Save as PDF</b> bila ingin file PDF.</small>
        </div>
        <button class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <h1>DAFTAR MOLD</h1>
        <p class="sub">PT Kyoraku Blowmolding Indonesia &nbsp;|&nbsp; Per {{ now()->format('d/m/Y') }} &nbsp;|&nbsp; {{ $filters }}</p>
        <p class="sum">
            Total {{ $molds->count() }} mold &nbsp;•&nbsp; Expired: {{ $counts['expired'] }}
            &nbsp;•&nbsp; Warning: {{ $counts['warning'] }} &nbsp;•&nbsp; Normal: {{ $counts['normal'] }}
        </p>

        <table>
            <thead>
                {{-- Urutan kolom sama dengan Excel (template, impor, dan unduh) --}}
                <tr>
                    <th>No</th>
                    <th>No Mold</th>
                    <th>Part name</th>
                    <th>Part no</th>
                    <th>Customer</th>
                    <th>Project</th>
                    <th>Kategori</th>
                    <th>Name Tag KMI</th>
                    <th>Spec</th>
                    <th>Tipe</th>
                    <th>Lokasi</th>
                    <th>Lokasi per tahun expired</th>
                    <th>Kebutuhan (pcs)</th>
                    <th>Supplier</th>
                    <th>Penggantian terakhir</th>
                    <th>Frekuensi penggantian</th>
                    <th>Satuan frekuensi</th>
                    <th>Lead time (mulai warning)</th>
                    <th>Satuan lead time</th>
                    {{-- Kolom tambahan yang dihitung sistem --}}
                    <th>Jatuh tempo</th>
                    <th>Sisa waktu</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($molds as $mold)
                    @php $days = (int) now()->startOfDay()->diffInDays($mold->next_due_date, false); @endphp
                    <tr>
                        <td class="c">{{ $loop->iteration }}</td>
                        <td class="c nw">{{ $mold->no_mold ?: '-' }}</td>
                        <td class="b">{{ $mold->part_name }}</td>
                        <td>
                            @forelse ($mold->part_no_list as $no)
                                <div>{{ $no }}</div>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td>{{ $mold->customer ?: '-' }}</td>
                        <td>{{ $mold->project ?: '-' }}</td>
                        <td class="c">{{ $mold->category ?: '-' }}</td>
                        <td>{{ $mold->name_tag_kmi ?: '-' }}</td>
                        <td>{{ $mold->spec ?: '-' }}</td>
                        <td>{{ $mold->type ?: '-' }}</td>
                        <td>{{ $mold->location ?: '-' }}</td>
                        <td>{{ $mold->location_yearly_expired ?: '-' }}</td>
                        <td class="c">{{ $mold->kebutuhan !== null ? $mold->kebutuhan : '-' }}</td>
                        <td>{{ $mold->supplier ?: '-' }}</td>
                        <td class="c nw">{{ $mold->last_replaced_date?->format('d/m/Y') ?? '-' }}</td>
                        <td class="c">{{ $mold->frequency_value }}</td>
                        <td class="c">{{ \App\Models\Mold::UNITS[$mold->frequency_unit] ?? $mold->frequency_unit }}</td>
                        <td class="c">{{ $mold->lead_time_value }}</td>
                        <td class="c">{{ \App\Models\Mold::UNITS[$mold->lead_time_unit] ?? $mold->lead_time_unit }}</td>
                        <td class="c nw">{{ $mold->next_due_date->format('d/m/Y') }}</td>
                        <td class="nw">{{ $days < 0 ? 'Terlambat ' . abs($days) . ' hari' : $days . ' hari lagi' }}</td>
                        <td class="c"><span class="badge badge-{{ $mold->status }}">{{ $mold->status_label }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="22" class="c" style="padding:20px;">Tidak ada mold yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="foot">
            <span>LotDate Mold</span>
            <span>Dicetak oleh {{ auth()->user()->name }} pada {{ now()->format('d/m/Y H:i') }}</span>
        </div>
    </div>
</body>
</html>