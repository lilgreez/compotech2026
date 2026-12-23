<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notifikasi Stok Kritis Spare Part — PT. Ina Forma Ultima</title>
</head>
<body style="margin:0; padding:24px; background-color:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#1e293b;">
    <div style="max-width:640px; margin:0 auto; background-color:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden;">
        <!-- Header -->
        <div style="background-color:#1e2433; padding:20px 24px; color:#ffffff;">
            <div style="font-size:11px; text-transform:uppercase; letter-spacing:1.2px; color:#94a3b8; font-weight:bold;">
                PT. INA FORMA ULTIMA — DIECAST APPLICATION SYSTEM (DAS)
            </div>
            <h1 style="margin:6px 0 0; font-size:18px; font-weight:bold; color:#ffffff;">
                Laporan Peringatan Stok Kritis Spare Part Mold
            </h1>
        </div>

        <!-- Body -->
        <div style="padding:24px;">
            <p style="margin:0 0 12px; font-size:14px; line-height:1.6;">
                Yth. <strong>Supervisor / PIC Moldshop PT. Ina Forma Ultima</strong>,
            </p>
            <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#334155;">
                Sistem DAS mendeteksi sebanyak <strong style="color:#dc2626;">{{ number_format($criticalCount) }} item spare part</strong> dalam kondisi <strong>Stok Kritis (&le; 2 unit)</strong> per tanggal <strong>{{ $sentAt }}</strong>. Mohon segera dilakukan tindak lanjut pengadaan atau revisi stok di Moldshop.
            </p>

            <!-- Summary Box -->
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:18px; border-collapse:collapse;">
                <tr>
                    <td style="width:33.3%; padding:10px 12px; background-color:#fef2f2; border:1px solid #fecaca; text-align:center;">
                        <div style="font-size:11px; color:#991b1b; font-weight:bold; text-transform:uppercase;">Total Kritis</div>
                        <div style="font-size:20px; color:#dc2626; font-weight:bold; margin-top:4px;">{{ number_format($criticalCount) }}</div>
                    </td>
                    <td style="width:33.3%; padding:10px 12px; background-color:#eff6ff; border:1px solid #bfdbfe; text-align:center;">
                        <div style="font-size:11px; color:#1e40af; font-weight:bold; text-transform:uppercase;">Sudah List Order</div>
                        <div style="font-size:20px; color:#2563eb; font-weight:bold; margin-top:4px;">{{ number_format($orderedCount) }}</div>
                    </td>
                    <td style="width:33.3%; padding:10px 12px; background-color:#fffbeb; border:1px solid #fde68a; text-align:center;">
                        <div style="font-size:11px; color:#92400e; font-weight:bold; text-transform:uppercase;">Belum Diorder</div>
                        <div style="font-size:20px; color:#d97706; font-weight:bold; margin-top:4px;">{{ number_format($unhandledCount) }}</div>
                    </td>
                </tr>
            </table>

            <!-- Sample Critical Items Table -->
            @if(!empty($sampleItems))
                <div style="font-size:12px; font-weight:bold; color:#475569; text-transform:uppercase; margin-bottom:8px;">
                    Ringkasan Item Paling Kritis (Top {{ count($sampleItems) }})
                </div>
                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; font-size:12px; border:1px solid #e2e8f0; margin-bottom:18px;">
                    <thead>
                        <tr style="background-color:#f8fafc; color:#475569; text-align:left;">
                            <th style="border-bottom:1px solid #e2e8f0;">Kode Part</th>
                            <th style="border-bottom:1px solid #e2e8f0;">Nama Part</th>
                            <th style="border-bottom:1px solid #e2e8f0; text-align:center;">Stok</th>
                            <th style="border-bottom:1px solid #e2e8f0; text-align:center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sampleItems as $item)
                            <tr>
                                <td style="border-bottom:1px solid #f1f5f9; font-weight:bold; color:#0f172a;">{{ $item['part_code'] }}</td>
                                <td style="border-bottom:1px solid #f1f5f9; color:#334155;">{{ $item['name'] }}</td>
                                <td style="border-bottom:1px solid #f1f5f9; text-align:center; font-weight:bold; color:#dc2626;">{{ $item['current_stock'] }} unit</td>
                                <td style="border-bottom:1px solid #f1f5f9; text-align:center;">
                                    @if(!empty($item['is_ordered']))
                                        <span style="display:inline-block; padding:2px 8px; border-radius:4px; background-color:#dbeafe; color:#1d4ed8; font-weight:bold; font-size:11px;">List Order</span>
                                    @else
                                        <span style="display:inline-block; padding:2px 8px; border-radius:4px; background-color:#fee2e2; color:#b91c1c; font-weight:bold; font-size:11px;">Perlu Order</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <p style="margin:0 0 18px; font-size:13px; color:#475569; line-height:1.5;">
                Daftar lengkap seluruh spare part kritis terlampir dalam file Excel (<strong>LessStockMoldParts.xlsx</strong>). Silakan akses DAS untuk menindaklanjuti atau memperbarui stok:
            </p>

            <!-- Action Links -->
            <div style="margin-bottom:20px;">
                <a href="{{ route('parts-stock.index', ['tab' => 'low']) }}" style="display:inline-block; padding:10px 18px; background-color:#2563eb; color:#ffffff; text-decoration:none; border-radius:8px; font-size:13px; font-weight:bold; margin-right:8px;">
                    Buka Daftar Stok Kritis
                </a>
                <a href="{{ route('part-orders.index') }}" style="display:inline-block; padding:10px 18px; background-color:#f8fafc; color:#1e293b; border:1px solid #cbd5e1; text-decoration:none; border-radius:8px; font-size:13px; font-weight:bold;">
                    Buka List Order
                </a>
            </div>
        </div>

        <!-- Footer -->
        <div style="background-color:#f8fafc; padding:14px 24px; border-top:1px solid #e2e8f0; font-size:11px; color:#64748b; line-height:1.5;">
            Email ini dikirimkan secara otomatis oleh Diecast Application System (DAS) PT. Ina Forma Ultima. Mohon tidak membalas email ini. Jika terdapat kendala data, hubungi Plant IT Administrator.
        </div>
    </div>
</body>
</html>
