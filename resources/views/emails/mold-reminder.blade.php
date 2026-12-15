@php
    $groups = $molds
        ->sortBy(fn ($m) => $m->next_due_date->timestamp)
        ->groupBy('status');

    $sections = [
        'expired' => ['label' => 'Expired',  'head' => '#9b0a14', 'bg' => '#fdecee', 'fg' => '#9b0a14'],
        'warning' => ['label' => 'Warning',  'head' => '#7a5b00', 'bg' => '#fff8dc', 'fg' => '#7a5b00'],
    ];
@endphp

<div style="background:#f4f5f7; padding:24px 0; font-family: Arial, Helvetica, sans-serif; font-size:14px; color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td align="center">
                <table role="presentation" width="760" cellpadding="0" cellspacing="0" border="0"
                       style="max-width:760px; width:100%; background:#ffffff; border-radius:8px; overflow:hidden; border:1px solid #e2e6ec;">

                    {{-- Header merah --}}
                    <tr>
                        <td style="background:#e60012; color:#ffffff; padding:18px 24px;">
                            <div style="font-size:18px; font-weight:bold;">LotDate Mold</div>
                            <div style="font-size:12px; opacity:.9;">PT Kyoraku Blowmolding Indonesia</div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 12px;">Halo {{ $recipientName }},</p>
                            <p style="margin:0 0 20px;">
                                {{ $molds->count() }} mold berikut perlu perhatian:
                                @if (($groups['expired'] ?? collect())->count())
                                    <b style="color:#9b0a14;">{{ $groups['expired']->count() }} sudah Expired</b>
                                @endif
                                @if (($groups['expired'] ?? collect())->count() && ($groups['warning'] ?? collect())->count())
                                    dan
                                @endif
                                @if (($groups['warning'] ?? collect())->count())
                                    <b style="color:#7a5b00;">{{ $groups['warning']->count() }} masuk masa Warning</b>
                                @endif
                                .
                            </p>

                            @foreach ($sections as $key => $s)
                                @php $rows = $groups[$key] ?? collect(); @endphp

                                @if ($rows->isNotEmpty())
                                    {{-- Judul bagian --}}
                                    <div style="margin:24px 0 8px; font-size:15px; font-weight:bold; color:{{ $s['head'] }};">
                                        {{ $s['label'] }} ({{ $rows->count() }} mold)
                                    </div>

                                    <table cellpadding="0" cellspacing="0" border="0" width="100%"
                                           style="border-collapse:collapse; border:1px solid #e2e6ec; font-size:12px;">
                                        <thead>
                                            <tr style="background:{{ $s['head'] }}; color:#ffffff;">
                                                <th align="left" style="padding:8px; width:60px;">No Mold</th>
                                                <th align="left" style="padding:8px;">Part Name</th>
                                                <th align="left" style="padding:8px; width:90px;">Name Tag KMI</th>
                                                <th align="left" style="padding:8px; width:150px;">Part No</th>
                                                <th align="left" style="padding:8px; width:60px;">Lokasi</th>
                                                <th align="left" style="padding:8px; width:80px;">Jatuh Tempo</th>
                                                <th align="left" style="padding:8px; width:90px;">Sisa Waktu</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($rows as $m)
                                                @php
                                                    $days    = (int) now()->startOfDay()->diffInDays($m->next_due_date, false);
                                                    $partNos = is_array($m->part_no_list) ? $m->part_no_list : (array) $m->part_no_list;
                                                    $partNoHtml = collect($partNos)->map(fn ($p) => e($p))->implode('<br>');
                                                @endphp
                                                <tr style="border-top:1px solid #e2e6ec; background:{{ $loop->even ? $s['bg'] : '#ffffff' }};" valign="top">
                                                    <td style="padding:8px; white-space:nowrap;">{{ $m->no_mold ?: '-' }}</td>
                                                    <td style="padding:8px; font-weight:bold;">{{ $m->part_name ?? '-' }}</td>
                                                    <td style="padding:8px;">{{ $m->name_tag_kmi ?: '-' }}</td>
                                                    <td style="padding:8px;">{!! $partNoHtml !== '' ? $partNoHtml : '-' !!}</td>
                                                    <td style="padding:8px; white-space:nowrap;">{{ $m->location ?: '-' }}</td>
                                                    <td style="padding:8px; white-space:nowrap;">{{ $m->next_due_date->format('d/m/Y') }}</td>
                                                    <td style="padding:8px; white-space:nowrap; font-weight:bold; color:{{ $s['fg'] }};">
                                                        {{ $days < 0 ? 'Terlambat ' . abs($days) . ' hari' : $days . ' hari lagi' }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @endif
                            @endforeach

                            <p style="margin:24px 0 16px;">Mohon PIC segera mencatat penggantian di aplikasi LotDate Mold.</p>

                            <a href="{{ route('molds.index') }}"
                               style="display:inline-block; background:#e60012; color:#ffffff; text-decoration:none; padding:10px 20px; border-radius:6px; font-weight:bold;">
                                Buka Daftar Mold
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:14px 24px; background:#f8fafc; color:#94a3b8; font-size:12px; border-top:1px solid #e2e6ec;">
                            Email otomatis dari sistem LotDate Mold. Mohon tidak membalas email ini.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>