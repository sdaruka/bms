<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 14px;
            color: #333;
            line-height: 1.6;
        }
        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 30px;
        }
        .header {
            border-bottom: 2px solid #c19d53;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .header table {
            width: 100%;
        }
        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #c19d53;
        }
        .invoice-title {
            text-align: right;
            font-size: 32px;
            text-transform: uppercase;
            color: #999;
        }
        .info-table {
            width: 100%;
            margin-bottom: 40px;
        }
        .info-table td {
            vertical-align: top;
            width: 50%;
        }
        .section-title {
            font-weight: bold;
            color: #c19d53;
            margin-bottom: 10px;
            text-transform: uppercase;
            font-size: 12px;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 40px;
        }
        .details-table th {
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
            padding: 12px;
            text-align: left;
            font-weight: bold;
        }
        .details-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        .totals-table {
            width: 40%;
            margin-left: 60%;
        }
        .totals-table td {
            padding: 8px 12px;
        }
        .totals-table .grand-total {
            font-weight: bold;
            color: #c19d53;
            font-size: 18px;
            border-top: 2px solid #eee;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 12px;
            color: #999;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="invoice-box">
        <div class="header">
            <table>
                <tr>
                    <td class="logo">BoutiqueIQ</td>
                    <td class="invoice-title">Invoice</td>
                </tr>
            </table>
        </div>

        <table class="info-table">
            <tr>
                <td>
                    <div class="section-title">From</div>
                    <strong>BoutiqueIQ / Bhumi's</strong><br>
                    WZ 1164, RANI BAGH<br>
                    DELHI 110034<br>
                    Phone: +91 9717587083<br>
                    Email: support@boutiqueiq.com
                </td>
                <td style="text-align: right;">
                    <div class="section-title">Invoice Details</div>
                    <strong>Invoice #:</strong> {{ $invoice->invoice_number }}<br>
                    <strong>Date:</strong> {{ $invoice->created_at->format('d M, Y') }}<br>
                    <strong>Due Date:</strong> {{ $invoice->due_date ? $invoice->due_date->format('d M, Y') : 'N/A' }}<br>
                    <strong>Status:</strong> {{ strtoupper($invoice->status) }}
                </td>
            </tr>
            <tr>
                <td style="padding-top: 20px;">
                    <div class="section-title">Bill To</div>
                    <strong>{{ $invoice->company->name }}</strong><br>
                    {{ $invoice->company->contact_person }}<br>
                    {{ $invoice->company->address }}<br>
                    Phone: {{ $invoice->company->phone }}<br>
                    Email: {{ $invoice->company->email }}
                </td>
                <td></td>
            </tr>
        </table>

        <table class="details-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th style="text-align: center;">Cycle</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>{{ $invoice->subscription->plan->name }} Plan</strong><br>
                        <small>Subscription for {{ $invoice->company->name }}</small>
                    </td>
                    <td style="text-align: center;">{{ ucfirst($invoice->subscription->plan->billing_cycle) }}</td>
                    <td style="text-align: right;">₹{{ number_format($invoice->amount, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <table class="totals-table">
            <tr>
                <td>Subtotal:</td>
                <td style="text-align: right;">₹{{ number_format($invoice->amount, 2) }}</td>
            </tr>
            <tr>
                <td>Tax (GST 18%):</td>
                <td style="text-align: right;">₹{{ number_format($invoice->tax, 2) }}</td>
            </tr>
            <tr class="grand-total">
                <td>Total:</td>
                <td style="text-align: right;">₹{{ number_format($invoice->total, 2) }}</td>
            </tr>
        </table>

        <div class="footer">
            Thank you for choosing BoutiqueIQ. This is a computer-generated invoice and does not require a signature.<br>
            For any queries, contact us at support@boutiqueiq.com
        </div>
    </div>
</body>
</html>
