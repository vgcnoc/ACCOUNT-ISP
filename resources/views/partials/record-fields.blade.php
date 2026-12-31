@php
    $amountRules = 'min="1" max="999999999999" required';
    if ($posted) {
        input('Tanggal transaksi', 'date', $value('date', $originalDate), 'date', 'required max="'.bookDate().'"');
    }
    if ($kind === 'invoice') {
        $options = $row['billing_month'] || $payments ? array_filter($customers, fn ($c) => $c['id'] === $row['customer_id']) : $customers;
        selectField('Pelanggan', 'customer', fieldOptions($options), $value('customer', $row['customer_id']));
        input('Jatuh tempo', 'due_date', $value('due_date', $row['due_date']), 'date', 'required');
    }
    if ($kind === 'expense') {
        input('Pemasok atau penerima', 'vendor', $value('vendor', $row['vendor']), 'text', 'required maxlength="180"'.($payments ? ' readonly' : ''));
    }
    if ($opening) {
        $ref = $kind === 'invoice' ? $row['notes'] : \Illuminate\Support\Str::after($row['description'], 'Saldo awal utang · ');
        input('Nomor dokumen asal', 'reference', $value('reference', $ref), 'text', 'required maxlength="100"');
        input('Saldo awal (Rp)', 'amount', $value('amount', $row['amount'] ?? $row['total']), 'number', $amountRules);
        if ($kind === 'expense') input('Jatuh tempo', 'due_date', $value('due_date', $row['due_date']), 'date', 'required');
    } elseif ($kind === 'expense') {
        input('Keterangan', 'description', $value('description', $row['description']), 'text', 'required maxlength="180"');
        input('Nominal (Rp)', 'amount', $value('amount', $row['amount']), 'number', $amountRules);
        selectField('Akun biaya atau aset', 'account', fieldOptions($accounts), $value('account', $row['account_id']));
        $methods = ['payable' => 'Utang pemasok'];
        if (!$payments) $methods['cash'] = 'Langsung dibayar';
        selectField('Cara pencatatan', 'method', $methods, $value('method', $row['cash_account_id'] ? 'cash' : 'payable'));
        echo '<div data-expense-cash>';
        selectField('Akun pembayaran', 'cash', cashOptions($ledger), $value('cash', $row['cash_account_id']), false);
        echo '</div><div data-expense-due>';
        input('Jatuh tempo utang', 'due_date', $value('due_date', $row['due_date']), 'date');
        echo '</div>';
    } elseif ($kind === 'asset') {
        input('Nama aset', 'name', $value('name', $row['name']), 'text', 'required maxlength="180"');
        selectField('Kategori', 'category', \App\Accounting\FixedAssets::CATEGORIES, $value('category', $row['category']));
        input('Lokasi atau POP', 'location', $value('location', $row['location']), 'text', 'maxlength="120"');
        input('Nomor seri atau referensi', 'reference', $value('reference', $row['reference']), 'text', 'maxlength="100"');
        echo '<p class="notice">Untuk mengubah nilai perolehan atau jadwal penyusutan, balikkan transaksi terkait dari detail aset lalu catat kembali.</p>';
    } elseif ($kind === 'account') {
        input('Nama akun', 'name', $value('name', $row['name']), 'text', 'required maxlength="180"');
        if (!$used && !$row['system_key']) {
            input('Kode akun', 'code', $value('code', $row['code']), 'text', 'required pattern="[0-9]{3,12}"');
            selectField('Jenis akun', 'type', accountTypes(), $value('type', $row['type']));
        } else echo '<p class="notice">Kode dan jenis akun sistem atau akun dengan riwayat transaksi dipertahankan.</p>';
    } elseif ($kind === 'subscription') {
        selectField('Paket layanan', 'plan', fieldOptions($plans), $value('plan', $row['plan_id']));
        input('Lokasi layanan', 'location', $value('location', $row['location']), 'text', 'maxlength="150"');
        input('Tarif kontrak per bulan (Rp)', 'price', $value('price', $row['price']), 'number', 'required min="1" max="999999999"');
        input('Pajak (%)', 'tax', $value('tax', $row['tax']/100), 'number', 'required min="0" max="100" step="0.01"');
        input('Tanggal mulai', 'start_date', $value('start_date', $row['start_date']), 'date', $used ? 'readonly' : 'required');
        input('Tanggal berakhir (kosongkan jika masih aktif)', 'end_date', $value('end_date', $row['end_date']), 'date');
        echo '<p class="notice">Periksa tarif kontrak jika mengganti paket. Tagihan yang sudah terbit tetap menggunakan rincian semula.</p>';
    } elseif ($kind === 'user') {
        input('Nama', 'name', $value('name', $row['name']), 'text', 'required maxlength="80"');
        input('Nama pengguna', 'username', $value('username', $row['username']), 'text', 'required minlength="3" maxlength="50"');
        if ($row['role'] !== 'owner') selectField('Peran', 'role', ['accountant' => 'Akuntan', 'viewer' => 'Pembaca'], $value('role', $row['role']));
    } elseif (in_array($kind, ['payment','expense_payment','cash_transfer'], true)) {
        if ($kind === 'cash_transfer') {
            selectField('Akun asal', 'from', cashOptions($ledger), $value('from', $row['from_account_id']));
            selectField('Akun tujuan', 'to', cashOptions($ledger), $value('to', $row['to_account_id']));
        } else selectField('Kas atau bank', 'cash', cashOptions($ledger), $value('cash', $row['cash_account_id']));
        input('Nominal (Rp)', 'amount', $value('amount', $row['amount']), 'number', $amountRules);
        input('Referensi', 'reference', $value('reference', $row['reference']), 'text', 'maxlength="120"');
    }
@endphp
@if ($kind === 'account' && !$used && !$row['system_key'])
    <label class="check-field"><input name="cash" type="checkbox" @checked($value('cash', $row['cash']))>Akun aset kas atau bank</label>
@endif
@if ($kind === 'invoice' && !$opening)
    @php
        $fixedLines = (bool) $row['billing_month'];
        $rates = json_decode($row['snapshot'], true)['rates'] ?? [];
        $count = !$fixedLines && is_array(old('item_description')) ? count(old('item_description')) : count($items);
    @endphp
    <div class="line-editor" data-lines data-max="{{ max(30,count($items)) }}" data-invoice-lines>
        <h2>Rincian tagihan {{ $row['billing_month'] }}</h2>
        <div data-line-list>
            @for ($i=0; $i<$count; $i++)
                @php
                    $source = $items[$i] ?? null;
                    $rate = isset($rates[$i]) ? $rates[$i] / 100 : ($source ? round($source['tax'] * 100 / ($source['quantity'] * $source['price']), 2) : 0);
                    $line = [
                        'description' => $value("item_description.$i", $source['description'] ?? ''),
                        'quantity' => $value("quantity.$i", $source['quantity'] ?? 1),
                        'price' => $value("price.$i", $source['price'] ?? ''),
                        'rate' => $value("rate.$i", $rate),
                    ];
                @endphp
                @include('partials.invoice-row', ['item' => $line])
            @endfor
        </div>
        <template data-line-template>@include('partials.invoice-row', ['item' => []])</template>
        <button type="button" class="btn small" data-add-line @if ($fixedLines) hidden @endif>Tambah baris</button>
        <p class="line-total">Total tagihan <strong data-invoice-total></strong></p>
    </div>
    @php
        textarea('Catatan tagihan', 'notes', $value('notes', $row['notes']), 1500);
    @endphp
@elseif ($kind === 'manual')
    @php
        input('Keterangan', 'description', $value('description', $row['description']), 'text', 'required maxlength="180"');
        selectField('Kelompok arus kas', 'category', ['' => 'Tanpa mutasi kas atau tinjau nanti'] + \App\Accounting\CashFlow::GROUPS, $value('category', $row['category']), false);
        $count = is_array(old('account')) ? count(old('account')) : count($items);
    @endphp
    <div class="line-editor" data-lines data-max="40" data-min="2" data-journal-lines>
        <h2>Baris jurnal</h2>
        <div data-line-list>
            @for ($i=0; $i<$count; $i++)
                @php
                    $line = ['account_id' => $value("account.$i", $items[$i]['account_id'] ?? ''),
                        'debit' => $value("debit.$i", $items[$i]['debit'] ?? ''),
                        'credit' => $value("credit.$i", $items[$i]['credit'] ?? '')];
                @endphp
                @include('partials.journal-row', ['options' => $accountOptions, 'entry' => $line, 'removable' => false])
            @endfor
        </div>
        <template data-line-template>@php journalRow($accountOptions, true); @endphp</template>
        <button type="button" class="btn small" data-add-line>Tambah baris</button>
        <div class="line-total">Debit <strong data-debit-total></strong> Kredit <strong data-credit-total></strong></div>
    </div>
@elseif ($kind === 'reconciliation')
    <p class="notice">Sesuaikan pencocokan per {{ idDate($row['date']) }}. Rekonsiliasi lama akan dibuka kembali dan diganti setelah saldo cocok.</p>
    @php
        $selected = old('lines', array_column($matches, 'id'));
        $selected = is_array($selected) ? $selected : [];
    @endphp
    <div data-reconciliation data-opening="{{ $row['opening_statement'] }}" class="stacked">
        <div class="table-scroll"><table><thead><tr><th>Cocok</th><th>Tanggal</th><th>Jurnal</th><th>Keterangan</th><th class="amount">Mutasi</th></tr></thead><tbody>
            @foreach (array_merge($matches, $available) as $line)
                <tr><td><input class="match-box" aria-label="Cocokkan {{ $line['number'] }}" type="checkbox" name="lines[]" value="{{ $line['id'] }}" data-net="{{ $line['debit']-$line['credit'] }}" @checked(in_array($line['id'], $selected))></td>
                    <td>{{ idDate($line['date']) }}</td><td>{{ $line['number'] }}</td><td>{{ $line['description'] }}</td><td class="amount">{{ rp($line['debit']-$line['credit']) }}</td></tr>
            @endforeach
        </tbody></table></div>
        @php
            input('Saldo akhir rekening koran (Rp)', 'statement', $value('statement', $row['closing_statement']), 'number', 'required');
            textarea('Catatan', 'notes', $value('notes', $row['notes']), 500);
        @endphp
        <div class="line-total">Saldo cocok <strong data-cleared-balance></strong> Selisih <strong data-cleared-difference></strong></div>
    </div>
@endif
