<!DOCTYPE html>
<html lang="{{ $isAr ? 'ar' : 'en' }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: dejavusans, sans-serif;
            font-size: 9.5pt;
            color: #0f172a;
            direction: {{ $isAr ? 'rtl' : 'ltr' }};
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5px solid #001841;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand-name {
            font-size: 18pt;
            font-weight: bold;
            color: #001841;
            margin: 0;
        }
        .brand-sub {
            font-size: 8.5pt;
            color: #475569;
            margin-top: 2px;
        }
        .doc-title {
            font-size: 14pt;
            font-weight: bold;
            color: #2563eb;
            margin: 0;
        }
        .doc-meta {
            font-size: 8.2pt;
            color: #64748b;
            line-height: 1.5;
        }
        .info-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .info-box td {
            padding: 8px 10px;
            vertical-align: top;
            font-size: 8.8pt;
            border-right: {{ $isAr ? 'none' : '1px solid #e2e8f0' }};
            border-left: {{ $isAr ? '1px solid #e2e8f0' : 'none' }};
        }
        .info-label {
            font-size: 7.8pt;
            color: #64748b;
            font-weight: bold;
        }
        .info-value {
            font-size: 9.2pt;
            color: #0f172a;
            font-weight: bold;
            margin-top: 2px;
        }
        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 14px -6px;
        }
        .summary-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 9px 10px;
            text-align: center;
        }
        .summary-card.credit { border-top: 3px solid #059669; }
        .summary-card.debit  { border-top: 3px solid #dc2626; }
        .summary-card.open   { border-top: 3px solid #64748b; }
        .summary-card.close  { border-top: 3px solid #001841; background: #eff6ff; }
        .summary-lbl {
            font-size: 7.8pt;
            color: #475569;
            font-weight: bold;
        }
        .summary-val {
            font-size: 11.5pt;
            font-weight: bold;
            margin-top: 3px;
            color: #0f172a;
        }
        .summary-val.green { color: #059669; }
        .summary-val.red   { color: #dc2626; }
        .summary-val.navy  { color: #001841; }

        .tx-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.4pt;
        }
        .tx-table thead th {
            background: #001841;
            color: #ffffff;
            padding: 8px 6px;
            font-weight: bold;
            text-align: {{ $isAr ? 'right' : 'left' }};
            border: 1px solid #001841;
        }
        .tx-table thead th.num,
        .tx-table tbody td.num {
            text-align: {{ $isAr ? 'left' : 'right' }};
            white-space: nowrap;
        }
        .tx-table tbody tr:nth-child(even) td {
            background: #f8fafc;
        }
        .tx-table tbody td {
            padding: 7px 6px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .badge-credit {
            color: #065f46;
            background: #d1fae5;
            padding: 2px 6px;
            font-size: 7.5pt;
            font-weight: bold;
        }
        .badge-debit {
            color: #991b1b;
            background: #fee2e2;
            padding: 2px 6px;
            font-size: 7.5pt;
            font-weight: bold;
        }
        .amt-credit { color: #059669; font-weight: bold; }
        .amt-debit  { color: #dc2626; font-weight: bold; }
        .empty-row {
            text-align: center;
            color: #64748b;
            padding: 22px 10px;
            font-size: 9.5pt;
        }
        .footer-note {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 7.6pt;
            color: #64748b;
            text-align: center;
            line-height: 1.5;
        }
    </style>
</head>
<body>

    <table class="header-table">
        <tr>
            <td style="width: 58%; vertical-align: middle; padding-bottom: 10px;">
                <p class="brand-name">{{ $siteName }}</p>
                <p class="brand-sub">
                    @if(!empty($companyEmail)) {{ $companyEmail }} @endif
                    @if(!empty($companyPhone)) &nbsp;|&nbsp; {{ $companyPhone }} @endif
                    @if(!empty($companyTaxNo)) <br>{{ $isAr ? 'الرقم الضريبي:' : 'VAT No:' }} {{ $companyTaxNo }} @endif
                </p>
            </td>
            <td style="width: 42%; text-align: {{ $isAr ? 'left' : 'right' }}; vertical-align: middle; padding-bottom: 10px;">
                <p class="doc-title">{{ $isAr ? 'كشف حساب المحفظة' : 'Wallet Account Statement' }}</p>
                <div class="doc-meta">
                    {{ $isAr ? 'رقم الكشف:' : 'Statement No:' }} <strong>{{ $statementNo }}</strong><br>
                    {{ $isAr ? 'تاريخ الإصدار:' : 'Issued:' }} {{ $issuedAt }}
                </div>
            </td>
        </tr>
    </table>

    <table class="info-box">
        <tr>
            <td style="width: 34%;">
                <div class="info-label">{{ $isAr ? 'بيانات العميل' : 'Customer' }}</div>
                <div class="info-value">{{ $customerName }}</div>
                <div style="font-size:8pt;color:#475569;">{{ $customerEmail }}</div>
                @if(!empty($customerPhone))
                    <div style="font-size:8pt;color:#475569;">{{ $customerPhone }}</div>
                @endif
            </td>
            <td style="width: 24%;">
                <div class="info-label">{{ $isAr ? 'رقم المحفظة / العملة' : 'Wallet / Currency' }}</div>
                <div class="info-value">#{{ $wallet->id }} &nbsp;({{ $wallet->currency }})</div>
                <div style="font-size:8pt;color:#475569;">
                    {{ $isAr ? 'الحالة:' : 'Status:' }}
                    {{ $wallet->status === 'active' ? ($isAr ? 'نشطة' : 'Active') : $wallet->status }}
                </div>
            </td>
            <td style="width: 24%;">
                <div class="info-label">{{ $isAr ? 'الفترة الزمنية' : 'Period' }}</div>
                <div class="info-value">{{ $periodLabel }}</div>
            </td>
            <td style="width: 18%;">
                <div class="info-label">{{ $isAr ? 'نوع الحركات' : 'Filter' }}</div>
                <div class="info-value">{{ $typeLabel }}</div>
            </td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            <td class="summary-card open" style="width: 25%;">
                <div class="summary-lbl">{{ $isAr ? 'الرصيد الافتتاحي' : 'Opening Balance' }}</div>
                <div class="summary-val">{{ number_format($openingBalance, 2) }} <span style="font-size:8pt;">{{ $wallet->currency }}</span></div>
            </td>
            <td class="summary-card credit" style="width: 25%;">
                <div class="summary-lbl">{{ $isAr ? 'إجمالي الإيداعات' : 'Total Credits' }}</div>
                <div class="summary-val green">+{{ number_format($totalCredit, 2) }} <span style="font-size:8pt;">{{ $wallet->currency }}</span></div>
            </td>
            <td class="summary-card debit" style="width: 25%;">
                <div class="summary-lbl">{{ $isAr ? 'إجمالي المسحوبات' : 'Total Debits' }}</div>
                <div class="summary-val red">-{{ number_format($totalDebit, 2) }} <span style="font-size:8pt;">{{ $wallet->currency }}</span></div>
            </td>
            <td class="summary-card close" style="width: 25%;">
                <div class="summary-lbl">{{ $isAr ? 'الرصيد الختامي' : 'Closing Balance' }}</div>
                <div class="summary-val navy">{{ number_format($closingBalance, 2) }} <span style="font-size:8pt;">{{ $wallet->currency }}</span></div>
            </td>
        </tr>
    </table>

    <table class="tx-table">
        <thead>
            <tr>
                <th style="width: 14%;">{{ $isAr ? 'التاريخ' : 'Date' }}</th>
                <th style="width: 10%;">{{ $isAr ? 'المرجع' : 'Ref #' }}</th>
                <th style="width: 12%;">{{ $isAr ? 'النوع' : 'Type' }}</th>
                <th style="width: 34%;">{{ $isAr ? 'البيان / الوصف' : 'Description' }}</th>
                <th class="num" style="width: 15%;">{{ $isAr ? 'المبلغ' : 'Amount' }}</th>
                <th class="num" style="width: 15%;">{{ $isAr ? 'الرصيد بعد' : 'Balance After' }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $tx)
                @php $isCredit = $tx->type === 'credit'; @endphp
                <tr>
                    <td>
                        {{ $tx->created_at?->format('Y-m-d') }}<br>
                        <span style="font-size:7.4pt;color:#64748b;">{{ $tx->created_at?->format('H:i') }}</span>
                    </td>
                    <td style="font-family:monospace;font-size:7.8pt;">TX-{{ $tx->id }}</td>
                    <td>
                        <span class="{{ $isCredit ? 'badge-credit' : 'badge-debit' }}">
                            {{ $isCredit ? ($isAr ? 'إيداع' : 'Credit') : ($isAr ? 'خصم' : 'Debit') }}
                        </span>
                    </td>
                    <td>{{ $tx->description ?: ($isCredit ? ($isAr ? 'إيداع في المحفظة' : 'Wallet credit') : ($isAr ? 'خصم من المحفظة' : 'Wallet debit')) }}</td>
                    <td class="num {{ $isCredit ? 'amt-credit' : 'amt-debit' }}">
                        {{ $isCredit ? '+' : '-' }}{{ number_format((float) $tx->amount, 2) }} {{ $wallet->currency }}
                    </td>
                    <td class="num" style="font-weight:bold;">
                        {{ number_format((float) $tx->balance_after, 2) }} {{ $wallet->currency }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-row">
                        {{ $isAr ? 'لا توجد حركات مالية مطابقة للمعايير المحددة في هذه الفترة.' : 'No wallet transactions found matching the selected criteria.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        {{ $isAr
            ? 'هذا الكشف صادر إلكترونياً من منصة ' . $siteName . ' وهو معتمد ولا يحتاج إلى توقيع خطي. إجمالي عدد الحركات المعروضة: ' . $transactions->count() . '.'
            : 'This statement is electronically generated by ' . $siteName . ' and is valid without a signature. Total transactions shown: ' . $transactions->count() . '.' }}
    </div>

</body>
</html>
