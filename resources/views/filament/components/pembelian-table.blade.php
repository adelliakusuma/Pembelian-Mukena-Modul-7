<div class="p-4">
    <h2 class="text-lg font-bold mb-3">Data Pembelian</h2>

    <table class="w-full border border-gray-300">
        <thead>
            <tr class="bg-gray-100">
                <th class="border p-2">No Faktur</th>
                <th class="border p-2">Tanggal</th>
                <th class="border p-2">Supplier</th>
                <th class="border p-2 text-right">Tagihan</th>
                <th class="border p-2">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data as $row)
                <tr>
                    <td class="border p-2">{{ $row->no_faktur }}</td>
                    <td class="border p-2">{{ $row->tgl }}</td>
                    <td class="border p-2">{{ $row->supplier }}</td>
                    <td class="border p-2 text-right">
                        Rp {{ number_format($row->tagihan, 0, ',', '.') }}
                    </td>
                    <td class="border p-2">
                        {{ $row->status }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center p-3">
                        Data belum tersedia
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>