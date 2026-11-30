<div style="background:#f4f5f7; padding:24px 0; font-family: Arial, Helvetica, sans-serif; font-size:14px; color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td align="center">
                <table role="presentation" width="640" cellpadding="0" cellspacing="0" border="0"
                       style="max-width:640px; width:100%; background:#ffffff; border-radius:8px; overflow:hidden; border:1px solid #e2e6ec;">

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
                            <p style="margin:0 0 16px;">
                                {{ $molds->count() }} mold berikut sudah masuk masa <b>Warning</b> atau sudah melewati jatuh tempo penggantian:
                            </p>

                            <table cellpadding="8" cellspacing="0" border="0" width="100%"
                                   style="border-collapse:collapse; border:1px solid #e2e6ec;">
                                <thead>
                                    <tr style="background:#e60012; color:#ffffff;">
                                        <th align="left" style="padding:8px; font-size:13px;">Part Name</th>
                                        <th align="left" style="padding:8px; font-size:13px;">Part No</th>
                                        <th align="left" style="padding:8px; font-size:13px;">Lokasi</th>
                                        <th align="left" style="padding:8px; font-size:13px;">Jatuh Tempo</th>
                                        <th align="left" style="padding:8px; font-size:13px;">Sisa Waktu</th>
                                        <th align="left" style="padding:8px; font-size:13px;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($molds as $m)
                                        @php
                                            $days = (int) now()->startOfDay()->diffInDays($m->next_due_date, false);
                                            $bg   = ['expired' => '#f8c9cd', 'warning' => '#fff1bd', 'normal' => '#cdebd5'][$m->status] ?? '#ffffff';
                                            $fg   = ['expired' => '#9b0a14', 'warning' => '#7a5b00', 'normal' => '#1e6b3a'][$m->status] ?? '#000000';
                                            $partNos = is_array($m->part_no_list) ? $m->part_no_list : (array) $m->part_no_list;
                                        @endphp
                                        <tr style="border-top:1px solid #e2e6ec;">
                                            <td style="padding:8px; font-weight:bold;">{{ $m->part_name ?? '-' }}</td>
                                            <td style="padding:8px;">{{ $partNos ? implode(', ', $partNos) : '-' }}</td>
                                            <td style="padding:8px;">{{ $m->location ?: '-' }}</td>
                                            <td style="padding:8px;">{{ $m->next_due_date->format('d/m/Y') }}</td>
                                            <td style="padding:8px;">
                                                {{ $days < 0 ? 'Terlambat ' . abs($days) . ' hari' : $days . ' hari lagi' }}
                                            </td>
                                            <td style="padding:8px;">
                                                <span style="display:inline-block; padding:3px 10px; border-radius:10px; font-size:12px; font-weight:bold; background:{{ $bg }}; color:{{ $fg }};">
                                                    {{ $m->status_label }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            <p style="margin:20px 0;">Mohon PIC segera mencatat penggantian di aplikasi LotDate Mold.</p>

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