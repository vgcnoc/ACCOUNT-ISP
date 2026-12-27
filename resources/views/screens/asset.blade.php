@php
    pageTitle($asset['name'], $asset['code'].' · '.\App\Accounting\FixedAssets::CATEGORIES[$asset['category']],
        btn('Kembali', route('assets'), '', 'arrow-left').btn('Jurnal perolehan', route('journal', ['id' => $asset['acquisition_journal_id']]), '', 'book'));
    $assetOpen = !in_array($asset['status'], ['disposed', 'void'], true);
@endphp
<div class="detail-grid">
    <div class="detail-main">
        <section class="panel form-panel">
            <h2>Rincian aset</h2>
            <dl class="meta-grid">
                <div><dt>Harga perolehan</dt><dd>{{ rp($asset['cost']) }}</dd></div>
                <div><dt>Akumulasi penyusutan</dt><dd>{{ rp($asset['accumulated']) }}</dd></div>
                <div><dt>Nilai buku saat ini</dt><dd class="strong">{{ rp($asset['book_value']) }}</dd></div>
                <div><dt>Nilai residu</dt><dd>{{ rp($asset['residual']) }}</dd></div>
                <div><dt>Diperoleh</dt><dd>{{ idDate($asset['acquired_on']) }}</dd></div>
                <div><dt>Siap digunakan</dt><dd>{{ idDate($asset['in_service_on']) }}</dd></div>
                <div><dt>Awal jadwal penyusutan</dt><dd>{{ idDate($asset['depreciation_start']) }}</dd></div>
                <div><dt>Masa manfaat dari awal jadwal</dt><dd>{{ $asset['useful_months'] }} bulan</dd></div>
                <div><dt>Lokasi atau POP</dt><dd>{{ $asset['location'] ?: '—' }}</dd></div>
                <div><dt>Referensi</dt><dd>{{ $asset['reference'] ?: '—' }}</dd></div>
                @if ($asset['expense_id'])
                    <div><dt>Pengeluaran terkait</dt><dd><a class="table-link" href="{{ route('expense', ['id' => $asset['expense_id']]) }}">{{ $asset['expense_number'] }}</a></dd></div>
                @endif
                @if ($asset['disposal_id'])
                    <div><dt>Tanggal pelepasan</dt><dd>{{ idDate($asset['disposal_date']) }}</dd></div>
                    <div><dt>Hasil pelepasan</dt><dd>{{ rp($asset['proceeds']) }}</dd></div>
                @elseif ($asset['void_date'])
                    <div><dt>Tanggal pembatalan</dt><dd>{{ idDate($asset['void_date']) }}</dd></div>
                @endif
            </dl>
            @if ($canWrite && $asset['status'] !== 'void')
                <details class="asset-profile spaced">
                    <summary>Ubah identitas aset</summary>
                    @php
                        formStart('update_asset_profile', 'asset', $id, 'stacked narrow spaced');
                        input('Nama aset', 'name', $asset['name'], 'text', 'required maxlength="180"');
                        selectField('Kategori', 'category', \App\Accounting\FixedAssets::CATEGORIES, $asset['category']);
                        input('Lokasi atau POP', 'location', $asset['location'], 'text', 'maxlength="120"');
                        input('Nomor seri atau referensi', 'reference', $asset['reference'], 'text', 'maxlength="100"');
                        echo submit('Simpan identitas', 'check');
                    @endphp
                    </form>
                </details>
            @endif
        </section>
        <section class="panel">
            <div class="panel-heading"><h2>Riwayat penyusutan dan pelepasan</h2></div>
            @if (!$history)
                @php
                    emptyState('Belum ada penyusutan atau pelepasan untuk aset ini.', 'book');
                @endphp
            @else
                <div class="table-scroll"><table><thead><tr><th>Transaksi</th><th>Tanggal</th><th>Jurnal</th><th class="amount">Nominal</th><th>Status</th></tr></thead><tbody>
                    @foreach ($history as $entry)
                        <tr><td>{{ $entry['event'] }}@if ($entry['period'])<span class="table-sub">{{ idDate($entry['period'].'-01', 'month') }}</span>@endif</td>
                            <td>{{ idDate($entry['date']) }}</td><td><a class="table-link" href="{{ route('journal', ['id' => $entry['journal_id']]) }}">{{ $entry['number'] }}</a></td>
                            <td class="amount">{{ rp($entry['amount']) }}</td><td>{!! $entry['void_date'] ? badge('void', 'Dibalik') : badge('paid', 'Diposting') !!}</td></tr>
                    @endforeach
                </tbody></table></div>
            @endif
        </section>
    </div>
    @if ($canWrite && $asset['status'] !== 'void')
        <aside class="panel form-panel sidebar-panel">
            <h2>{{ $assetOpen ? 'Pelepasan aset' : 'Koreksi pelepasan' }}</h2>
            @if ($assetOpen)
                @php
                    formStart('dispose_asset', 'asset', $id, 'stacked');
                    input('Tanggal pelepasan', 'date', bookDate(), 'date', 'required max="'.bookDate().'"');
                    input('Hasil pelepasan (Rp)', 'proceeds', 0, 'number', 'required min="0" max="999999999999"');
                    selectField('Setor ke akun (jika ada hasil)', 'cash', cashOptions($ledger), '', false);
                    input('Keterangan pelepasan', 'reason', '', 'text', 'required maxlength="180"');
                    echo submit('Posting pelepasan', 'check');
                @endphp
                </form>
                @if ($hasDepreciation)
                    @include('partials.correction-form', ['operation' => 'reverse_depreciation', 'return' => 'asset', 'label' => 'Balikkan penyusutan terakhir'])
                @else
                    @include('partials.correction-form', ['operation' => 'cancel_asset', 'return' => 'asset', 'label' => 'Batalkan perolehan', 'dated' => true])
                @endif
            @else
                @include('partials.correction-form', ['operation' => 'reverse_disposal', 'return' => 'asset', 'label' => 'Balikkan pelepasan'])
            @endif
        </aside>
    @endif
</div>
