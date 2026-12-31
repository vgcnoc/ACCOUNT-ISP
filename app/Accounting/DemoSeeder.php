<?php
declare(strict_types=1);

namespace App\Accounting;

use DateTimeImmutable;

final class DemoSeeder
{
    public function seedFixedAssets(Ledger $ledger): void
    {
        if ($ledger->setting('fixed_assets_seeded') === '1' || $ledger->setting('locked_through') !== '') return;

        $ledger->atomic(function () use ($ledger): void {
            if ($ledger->setting('fixed_assets_seeded') === '1' || $ledger->setting('locked_through') !== '') return;
            if (!$ledger->one('SELECT id FROM fixed_assets LIMIT 1')) {
                $month = new DateTimeImmutable(date('Y-m-01'));
                $opening = $month->modify('-3 months')->modify('last day of this month')->format('Y-m-d');
                $original = $month->modify('-12 months')->format('Y-m-d');
                $assets = new FixedAssets($ledger);
                foreach ([
                    ['OLT Distribusi Barat', 'network', 'POP Bandung Barat', 28000000, 2000000, 6000000, 48, $original],
                    ['UPS Rack Inti', 'site', 'POP Kantor Pusat', 9600000, 500000, 1800000, 36, $original],
                    ['Switch Cadangan 24 Port', 'network', 'Gudang Cimahi', 4500000, 250000, 0, 36, $month->modify('+1 month')->format('Y-m-d')],
                ] as [$name, $category, $location, $cost, $residual, $accumulated, $months, $ready]) {
                    $assets->register(['method' => 'opening', 'name' => $name, 'category' => $category, 'location' => $location,
                        'cost' => $cost, 'residual' => $residual, 'opening_depreciation' => $accumulated, 'useful_months' => $months,
                        'acquired_on' => $original, 'recognized_on' => $opening, 'in_service_on' => $ready]);
                }
                $assets->runDepreciation($month->modify('-2 months')->format('Y-m'), true);
            }
            $ledger->set('fixed_assets_seeded', '1');
        });
    }

    public function seed(Ledger $ledger): void
    {
        if ($ledger->setting('seeded') === '1') return;
        $ledger->atomic(function () use ($ledger): void {
            if ($ledger->setting('seeded') === '1') return;
            $ledger->set('company', 'PT Lintas Aruna Digital');
            $ledger->set('email', 'billing@lintasaruna.example');
            $ledger->set('address', 'Jl. Terusan Buah Batu No. 18, Bandung, Jawa Barat');
            $ledger->set('phone', '022 3050 4820');
            $ledger->set('terms', '14');
            $ledger->set('payment_info', 'Bank operasional perusahaan · Cantumkan nomor tagihan saat transfer.');

            $plans = [];
            foreach ([['Bisnis 30 Mbps','30 Mbps',450000], ['Bisnis 50 Mbps','50 Mbps',750000],
                ['Bisnis 100 Mbps','100 Mbps',1250000], ['Dedicated 200 Mbps','200 Mbps',2750000],
                ['Dedicated 500 Mbps','500 Mbps',4800000], ['Rumah 20 Mbps','20 Mbps',220000]] as [$name, $speed, $price]) {
                $plans[] = $ledger->insert('INSERT INTO plans(name,speed,price) VALUES (?,?,?)', [$name, $speed, $price]);
            }
            $clients = [
                ['Pilar Karya Nusantara','Bandung',4], ['Nusa Data Integrasi','Cimahi',3], ['Klinik Bumi Sehat','Bandung',2],
                ['Ruang Reka Studio','Bandung',1], ['Mitra Pangan Lestari','Sumedang',3], ['Sagara Logistik','Bandung',3],
                ['Koperasi Tirta Mandiri','Cimahi',2], ['Kopi Tiga Nusa','Bandung',0], ['PT Daya Cipta Prima','Bandung',4],
                ['Atelier Sembilan','Bandung',1], ['SMA Cakrawala','Sumedang',2], ['Senyawa Media','Bandung',2],
                ['Sembada Teknologi','Cimahi',3], ['Arsip Kreatif','Bandung',1], ['Solusi Pijar Utama','Cimahi',4],
                ['Toko Bahan Karsa','Bandung',0], ['Mekar Jaya Teknik','Bandung',2], ['Damar Putra','Bandung',5],
            ];
            $anchor = new DateTimeImmutable(date('Y-m-01'));
            $beginning = $anchor->modify('-5 months')->format('Y-m-d');
            $live = (int) date('j');
            $subscriptions = [];
            foreach ($clients as $index => [$name, $area, $planIndex]) {
                $code = $ledger->next('PLG');
                $customer = $ledger->insert('INSERT INTO customers(code,name,email,phone,address,area) VALUES (?,?,?,?,?,?)',
                    [$code, $name, 'admin' . ($index + 1) . '@pelanggan.example', '08' . (1200051200 + $index), $area . ', Jawa Barat', $area]);
                $plan = $ledger->requireRow('SELECT * FROM plans WHERE id=?', [$plans[$planIndex]]);
                $start = $index > 14 ? $anchor->modify('-' . (17 - $index) . ' months')->format('Y-m-d') : $beginning;
                $subscription = $ledger->insert('INSERT INTO subscriptions(customer_id,plan_id,location,price,tax,start_date) VALUES (?,?,?,?,?,?)',
                    [$customer, $plan['id'], 'Kantor utama', $plan['price'], $plan['tax'], $start]);
                $subscriptions[] = [$subscription, $customer, $plan, $start];
            }
            $bank = $ledger->system('bank');
            $initial = $ledger->journal($beginning, 'Saldo awal Bank Operasional', 'manual', null, [[$bank, 26500000, 0], [$ledger->system('capital'), 0, 26500000]]);

            $ledger->set('cashflow.'.$initial, 'opening');
            for ($offset = 5; $offset >= 0; $offset--) {
                $cycle = $anchor->modify("-$offset months");
                $month = $cycle->format('Y-m');
                $spending = [
                    ['5100', 'Trans Koneksi Indonesia', 'Kapasitas upstream & transit IP', 8900000 + (5 - $offset) * 240000, 4],
                    ['5200', 'Tim Operasional', 'Gaji tim NOC dan administrasi', 6200000, 8],
                    ['5300', 'Sarana Fiber Abadi', 'Pemeliharaan ODP dan perangkat distribusi', 1100000 + ($offset % 3) * 240000, 13],
                    ['5400', 'Gedung Cakra', 'Sewa ruang POP dan listrik', 2400000, 18],
                    ['5900', 'Kantor Lintas Aruna', 'Administrasi dan transportasi lapangan', 680000 + ($offset % 2) * 145000, 22],
                ];
                foreach ($spending as [$code, $vendor, $description, $amount, $day]) {
                    $date = $cycle->setDate((int) $cycle->format('Y'), (int) $cycle->format('n'), $offset ? $day : min($day, $live))->format('Y-m-d');
                    $expenseAccount = (int) $ledger->scalar('SELECT id FROM accounts WHERE code=?', [$code]);
                    $ledger->expense($date, null, $vendor, $description, $amount, $expenseAccount, $bank);
                }
                foreach ($subscriptions as $i => [$subscription, $customer, $plan, $start]) {
                    if ($start > $cycle->format('Y-m-01')) continue;
                    $issueDay = $offset === 0 && $i < 6 ? max(1, $live - $i) : min(2 + ($i * 3) % 18, $offset ? 28 : $live);
                    $issue = $cycle->modify('+' . ($issueDay - 1) . ' days');
                    if ($offset === 0 && $i === 5) $issue = $cycle;
                    $dueDays = $offset === 0 && $i === 5 ? 9 : 14;
                    $id = $ledger->invoice($customer, $issue->format('Y-m-d'), $issue->modify("+$dueDays days")->format('Y-m-d'), [[
                        'description' => $plan['name'], 'quantity' => 1, 'price' => (int) $plan['price'],
                        'rate' => (int) $plan['tax'], 'subscription' => $subscription,
                    ]], 'Layanan koneksi internet bulanan.', $month);
                    if ($offset === 0 && in_array($i, [1, 3, 5, 8, 12], true)) continue;
                    $paymentDate = $issue->modify('+' . (1 + $i % 4) . ' days')->format('Y-m-d');
                    if ($paymentDate > bookDate()) $paymentDate = bookDate();
                    $amount = (int) $plan['price'];
                    if ($offset === 0 && in_array($i, [2, 6], true)) $amount = intdiv($amount, 2);
                    $ledger->receive($id, $paymentDate, $amount, $bank, 'Transfer bank');
                }
            }
            $ledger->set('seeded', '1');
        });
    }
}
