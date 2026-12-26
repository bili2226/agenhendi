<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stok</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h2 { margin: 0 0 4px 0; font-size: 16px; }
        p { margin: 0 0 12px 0; font-size: 10px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; font-size: 10px; text-transform: uppercase; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <h2>Laporan Stok Barang</h2>
    <p>Dicetak pada {{ now()->translatedFormat('d M Y, H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Satuan</th>
                <th class="text-right">Stok Gudang</th>
                <th class="text-right">Stok Toko</th>
                <th class="text-right">Total Stok</th>
                <th class="text-right">Min. Stok Toko</th>
                <th class="text-right">Nilai Stok</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($barang as $item)
                <tr>
                    <td>{{ $item->kode_barang }}</td>
                    <td>{{ $item->nama_barang }}</td>
                    <td>{{ $item->kategori ?? '-' }}</td>
                    <td>{{ $item->satuan ?? 'Pcs' }}</td>
                    <td class="text-right">{{ $item->stok_gudang }}</td>
                    <td class="text-right">{{ $item->stok_toko }}</td>
                    <td class="text-right">{{ $item->total_stok }}</td>
                    <td class="text-right">{{ $item->stok_minimum ?? 5 }}</td>
                    <td class="text-right">Rp {{ number_format($item->nilai_stok, 0, ',', '.') }}</td>
                    <td>{{ $item->status_label }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
