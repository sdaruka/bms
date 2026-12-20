@extends('layouts.main')
@section('title' , 'Print')

@section('content')
    <style>
        @media print {
            @page {
                size: A5 portrait !important;
                margin: .25in;
                font-family: sans-serif;
                font-size: 11pt;
                scale: 100%;
             /* Add footer content to the page */
                @bottom-right {
                    content: "Page " counter(page) " of " counter(pages);
                    font-size: 8pt;
                    color: #6c757d;
                }    
            }

            td {
        word-wrap: break-word;
        white-space: normal !important;
    }

    .narration-note {
        max-width: 100%;
        overflow-wrap: break-word;
        word-break: break-word;
    }

            

            body {
                background: none !important;
                margin: 0 !important;
                /* Also remove body margin */
                padding: 0 !important;
                background: none !important;
            }

            .print-container {
            max-width: 100%;
            width: 100%;
            page-break-inside: avoid;
            box-shadow: none;
            border: none !important;
        }
        .mobile-bottom-nav{
            display: none !important;
        }

            .table th,
            .table td {
                border: 1px solid #000 !important;
            }

            .btn,
            .navbar,
            .dropdown-menu,
            .modal,
            .sidebar {
                display: none !important;
            }

            img {
                max-width: 200px !important;
            }
        }

        .table th,
        {
        vertical-align: middle !important;
        }

        .invoice-header h5 {
            font-size: 1.2rem;
        }

        .logo-img {
            max-width: 60px;
        }

        .print-container {
            font-size: 12px;
            max-width: 850px;
            background: transparent;
        }
    </style>

    

    @php
        $subtotal = $order->items->sum(fn($i) => $i->rate * $i->quantity);
        $activeCompany = auth()->user()->company;
        $systemLogo = ($activeCompany && $activeCompany->logo) ? asset($activeCompany->logo) : asset('images/logo.png');
    @endphp

    @foreach (['Customer' => 'Customer Copy', 'Tailor' => 'Tailor Copy'] as $type => $title)
        <div class="print-container container my-3 p-3 border">
            <div class="row align-items-center mb-2 invoice-header">
                <div class="col-4 text-start">
                    <img src="{{ $systemLogo }}" alt="Logo" class="logo-img" style="width:10vw">
                </div>
                <div class="col-4 text-center">
                    <h6 class="fw-bold mb-0">{{ $title }}</h6>
                </div>
                <div class="col-4 text-end">
                    <h6 class="fw-bold mb-0">{{ $activeCompany->name }}</h6>
                    <p class="small mb-0">
                        {!! nl2br(e($activeCompany->address)) !!}<br>
                        @if($activeCompany->phone) Phone: {{ $activeCompany->phone }} @endif
                    </p>
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-4"><strong>Name:</strong> {{ $order->user->name }}</div>
                <div class="col-4"><strong>Phone:</strong> {{ $order->user->phone }}</div>
                <div class="col-4 text-end"><strong>Order No.:</strong> #{{ $order->order_number }}</div>
            </div>

            <div class="row mb-2">
                <div class="col-6"><strong>Order Date:</strong> {{ $order->order_date }}</div>
                <div class="col-6 text-end"><strong>Delivery Date:</strong> {{ $order->delivery_date }}</div>
            </div>

            @if ($type === 'Customer')
                <table class="table table-sm table-bordered mt-3 ">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center">Item</th>
                            <th class="text-center">Quantity</th>
                            <th class="text-center">Rate</th>
                            <th class="text-center">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>{{ $item->product->name ?? '-' }}

                                </td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end me-2">{{ number_format($item->rate, 2) }}</td>
                                <td class="text-end me-2">{{ number_format($item->rate * $item->quantity, 2) }}</td>
                                @if ($item->narration)
                            <tr>
                                <td colspan="4" class="text-muted fw-semibold narration-note">
                                    <strong>Note: {{ $item->narration }}</strong>
                                </td>
                            </tr>
                        @endif

                        </tr>
            @endforeach
            </tbody>
            </table>

            <div class="row text-end mt-2">
                <div class="col-12">
                    <strong>Subtotal:</strong> ₹{{ number_format($subtotal, 2) }}<br>
                    <strong>Design Charges:</strong> ₹{{ number_format($order->design_charge ?? 0, 2) }}<br>
                    <strong>Discount:</strong> ₹{{ number_format($order->discount, 2) }}<br>
                    <strong>Received:</strong> ₹{{ number_format($order->received, 2) }}<br>
                    <strong>Total:</strong> ₹{{ number_format($order->total_amount, 2) }}
                </div>
            </div>
            <div class="mt-2 d-flex justify-content-between fw-semibold">
                <strong>{{ $order->remarks }}</strong>

            </div>

            <div class="mt-4 d-flex justify-content-start font-size-sm">
                
                <ul class="list-unstyled">
                    <li><strong>Terms & Conditions:</strong> </li>
                    <li>1. Please check measurements and design before confirming the order.</li>
                    <li>2. No returns or exchanges on custom orders.</li>
                    <li>3. Delivery times may vary based on order complexity.</li>
                    <li>4. Please ensure to collect the order on or before the delivery date.</li>
                    <li>5. For any issues, please contact us within 7 days of delivery.</li>
                    <li>6. Bhumi's Fashion will not liable for <strong>Fitting, Alteration, or Lost of Goods</strong> after 07 days of delivery date </li>
                </ul>
            </div>
            <div class="mt-4 d-flex justify-content-end">
                <strong>Company Seal & Signature:</strong> ______________________
            </div>
        @else
            <table class="table table-sm table-bordered mt-3">
                <thead class="table-light">
                    <tr>
                        <th class="text-center">Item</th>
                        <th class="text-center">Qty</th>
                        <th class="text-center">Measurements</th>
                        <th class="text-center">Design</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td class="align-top">
                                <div style="display: flex; flex-direction: column;">
                                    {{ $item->product->name ?? '-' }}
                                </div>
                            </td>
                            <td class="text-center align-top">
                                <div style="display: flex; flex-direction: column;">
                                    {{ $item->quantity }}
                                </div>
                            </td>
                            <td class="align-top">
                                <div style="display: flex; flex-direction: column;">
                                    @foreach (config('measurements') as $key => $label)
                                        @php
                                            $matched = $item->measurements->firstWhere('name', $label);
                                        @endphp
                                        @if ($matched && $matched->pivot && $matched->pivot->value)
                                            <div><strong>{{ $label }}:</strong> {{ $matched->pivot->value }}</div>
                                        @endif
                                    @endforeach
                                </div>
                            </td>
                            <td class="align-top">
                                <div class="d-flex flex-wrap" style="max-width: 100px;">
                                    @foreach ($item->designs as $design)
                                        <img src="{{ asset($design->design_image) }}"
                                            alt="{{ $design->design_title ?? 'Design' }}" class="img-thumbnail me-1 mb-1"
                                            style="width: 45px; height: auto;">
                                    @endforeach
                                </div>
                            </td>

                        </tr>
                        @if ($item->narration)
                            <tr>
                                <td colspan="4" class="text-muted fw-semibold narration-note">
                                    <strong>Note:</strong> {{ $item->narration }}
                                </td>
                            </tr>
                        @endif
                    @endforeach

                </tbody>
            </table>
            <div class="mt-2 d-flex justify-content-between fw-semibold">
                <strong>{{ $order->remarks }}</strong>

            </div>
            <div class="mt-4 d-flex justify-content-end">
                <strong>Tailor Signature:</strong> ______________________
            </div>
    @endif

    <small class="text-muted d-block mt-1 text-end">Printed on {{ now()->format('d M Y H:i') }}</small>
    </div>

    @if (!$loop->last)
        <div style="page-break-after: always;"></div>
    @endif
    @endforeach

    <script>
        window.onload = function() {
            window.print();
        };
    </script>
@endsection
