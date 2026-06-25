@extends('backend.layouts.app')

@section('content')
    <style>
        .page-title {
            font-size: 42px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .page-subtitle {
            color: #6b7280;
            font-size: 18px;
            margin-bottom: 35px;
        }

        .top-filter-box,
        .table-card {
            background: #fff;
            border-radius: 20px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
        }

        .top-filter-box {
            padding: 24px;
            margin-bottom: 40px;
        }

        .search-box {
            position: relative;
        }

        .search-box i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 18px;
        }

        .search-input {
            height: 58px;
            border-radius: 14px;
            border: 1px solid #d1d5db;
            padding-left: 52px;
            font-size: 16px;
            box-shadow: none !important;
        }

        .custom-select-box,
        .export-btn,
        .new-btn {
            height: 58px;
            border-radius: 14px;
            font-weight: 600;
        }

        .custom-select-box {
            border: 1px solid #d1d5db;
            min-width: 160px;
        }

        .filter-icon {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            border: 1px solid #d1d5db;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            color: #6b7280;
            font-size: 18px;
            cursor: pointer;
        }

        .export-btn {
            border: 1px solid #d1d5db;
            background: #fff;
            padding: 0 24px;
        }

        .new-btn {
            background: var(--account-color);
            color: #fff;
            border: none;
            padding: 0 28px;
        }

        .new-btn:hover {
            background: #4338ca;
            color: #fff;
        }

        .table-card {
            overflow-x: auto;
        }

        .custom-table {
            margin-bottom: 0;
            min-width: 1200px;
        }

        .custom-table thead th {
            border: none;
            padding: 24px 18px;
            font-size: 12px;
            font-weight: 700;
            color: #9ca3af;
            letter-spacing: 1px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .custom-table tbody td {
            vertical-align: middle;
            border-top: 1px solid #eef0f3;
            padding: 19px 5px;
            font-weight: 400;
            white-space: nowrap;
        }

        .invoice-badge {
            background: #eef2ff;
            color: var(--account-color);
            border: 1px solid #c7d2fe;
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 700;
            display: inline-block;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }

        .green-dot {
            background: #10b981;
        }

        .red-dot {
            background: #fb7185;
        }

        .status-text {
            font-size: 14px;
            font-weight: 700;
        }

        .paid {
            color: #059669;
        }

        .unpaid {
            color: #e11d48;
        }

        .pill {
            padding: 7px 16px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 700;
            display: inline-block;
            line-height: 1;
        }

        .pill-success {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #86efac;
        }

        .pill-warning {
            background: #fff7ed;
            color: #d97706;
            border: 1px solid #fcd34d;
        }

        .pill-info {
            background: #e0f2fe;
            color: #0284c7;
            border: 1px solid #bae6fd;
        }

        .pill-danger {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .fee-box,
        .select-control {
            height: 44px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            font-weight: 600;
        }

        .fee-box {
            width: 100px;
        }

        .settle-btn {
            border-radius: 10px;
            background: #10b981;
            color: white;
            border: none;
            font-size: 12px;
            font-weight: 700;
            padding: 9px 16px;
            cursor: pointer;
            width: 100%;
        }

        .settle-btn:hover {
            background: #059669;
            color: white;
        }

        .settle-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .settled-btn {
            border-radius: 10px;
            background: #4f46e5;
            color: white;
            border: none;
            font-size: 12px;
            font-weight: 700;
            padding: 9px 16px;
            cursor: default;
            width: 100%;
        }

        .table-footer {
            padding: 20px 24px;
            border-top: 1px solid #eef0f3;
        }

        .footer-text {
            color: #6b7280;
            font-weight: 600;
            letter-spacing: .5px;
        }

        .pagination-btn {
            height: 42px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            background: #fff;
            padding: 0 18px;
            color: #9ca3af;
            font-weight: 600;
            margin: 0 4px;
        }

        .pagination-btn.active {
            background: var(--account-color);
            color: white;
            border-color: var(--account-color);
        }

        .settlement-fee-display {
            font-weight: 700;
            color: #4f46e5;
        }

        .courier-fee-input {
            background-color: #ffffff;
        }

        .settlement-info {
            font-size: 11px;
            color: #6b7280;
            margin-top: 5px;
            text-align: center;
        }
    </style>

    <div class="">
        <h1 class="page-title">Courier Settlement</h1>
        <p class="page-subtitle">
            Manage, track and reconcile courier delivery settlements.
        </p>

        <!-- Top Filter -->
        <div class="row align-items-center">
            <div class="col-md-7 d-flex align-items-center mb-3 mb-md-0">
                <div class="search-box flex-grow-1 mr-3 position-relative">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" class="form-control search-input" id="searchInput"
                        placeholder="Search by invoice or customer...">
                </div>
                <div class="filter-icon">
                    <i class="fas fa-filter"></i>
                </div>
            </div>

            <div class="col-md-5 d-flex align-items-center justify-content-md-end">
                <select class="custom-select custom-select-box mr-3" id="statusFilter" style="max-width: 270px;">
                    <option value="">All Statuses</option>
                    <option value="paid">Paid</option>
                    <option value="unpaid">Unpaid</option>
                    <option value="partial">Partial</option>
                </select>
                <button class="btn export-btn d-flex justify-content-center align-items-center mr-3" id="exportPDFBtn">
                    <i class="fas fa-file-pdf mr-2"></i> Export PDF
                </button>
            </div>
        </div>

        <!-- Table -->
        <div class="table-card">
            <table class="table custom-table" id="settlementTable">
                <thead>
                    <tr>
                        <th>INV #</th>
                        <th>CUSTOMER</th>
                        <th>STATUS</th>
                        <th>COURIER STATUS</th>
                        <th>DATE</th>
                        <th>TOTAL</th>
                        <th>SETT FEE</th>
                        <th>COUR FEE</th>
                        <th>ACCOUNT</th>
                        <th>COURIER</th>
                        <th>SETTLEMENT STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        @php
                            // Calculate total amount from due_amount
                            $totalAmount = $order->due_amount;

                            // Get existing values
                            $existingCourierFee = $order->courier_fee ?? 0;
                            $existingSettlementFee = $order->settlement_fee ?? 0;
                            $isSettled = $order->settlement_status == 'true' ? true : false;
                            // dd(!$isSettled);

                            // Get settlement charge percentage for calculation
                            $settlementCharge = 0;
                            if ($order->courier_name == 'steadfast' && isset($steadfast)) {
                                $settlementCharge = $steadfast->settlement_charge ?? 0;
                            } elseif ($order->courier_name == 'pathao' && isset($pathao)) {
                                $settlementCharge = $pathao->settlement_charge ?? 0;
                            }

                            // Calculate settlement fee if not settled
                            // if ($order->settlement_status == 'true') {
                            //     $amountAfterCourierFee = $totalAmount - $existingCourierFee;
                            //     $existingSettlementFee = ($amountAfterCourierFee * $settlementCharge) / 100;
                            // }

                            // Determine payment status
                            $paymentStatus = 'unpaid';
                            $statusDot = 'red-dot';
                            $statusTextClass = 'unpaid';
                            $statusText = 'NON PAID';

                            if ($order->payment_status == 'paid') {
                                $paymentStatus = 'paid';
                                $statusDot = 'green-dot';
                                $statusTextClass = 'paid';
                                $statusText = 'PAID';
                            } elseif ($order->partial_paid_amount > 0) {
                                $paymentStatus = 'partial';
                                $statusDot = 'yellow-dot';
                                $statusTextClass = 'partial';
                                $statusText = 'PARTIAL';
                            }

                            // Determine courier status badge class
                            $courierStatusClass = 'pill-warning';
                            if ($order->courier_status == 'delivered') {
                                $courierStatusClass = 'pill-success';
                            } elseif ($order->courier_status == 'partial_delivered') {
                                $courierStatusClass = 'pill-info';
                            } elseif ($order->courier_status == 'pending') {
                                $courierStatusClass = 'pill-danger';
                            }

                            $shippingAddress = json_decode($order->shipping_address, true);
                        @endphp
                        <tr class="order-row" data-payment-status="{{ $paymentStatus }}" data-order-id="{{ $order->id }}"
                            data-due-amount="{{ $totalAmount }}" data-settlement-charge="{{ $settlementCharge }}"
                            data-is-settled="{{ $isSettled ? 'true' : 'false' }}">
                            <td>
                                <span class="invoice-badge">{{ $order->code ?? 'INV-' . $order->id }}</span>
                            </td>
                            <td>{{ $shippingAddress['name'] ?? 'N/A' }}</td>
                            <td>
                                <span class="status-dot {{ $statusDot }}"></span>
                                <span class="status-text {{ $statusTextClass }}">{{ $statusText }}</span>
                            </td>
                            <td>
                                <span class="pill {{ $courierStatusClass }}">
                                    {{ strtoupper($order->courier_status ?? 'N/A') }}
                                </span>
                            </td>
                            <td>
                                <i class="far fa-calendar-alt text-muted mr-1"></i>
                                {{ date('Y-m-d', strtotime($order->created_at)) }}
                            </td>
                            <td class="total-amount">{{ single_price($totalAmount) }}</td>
                            <td class="settlement-fee-display settlement-fee-cell" data-order-id="{{ $order->id }}">
                                {{ single_price($order->settlement_fee) ?? 0.0 }}
                            </td>
                            <td>
                                <div class="d-flex form-group mb-0 border rounded-2">
                                    @if ($order->courier_status == 'partial_delivered')
                                        <div class="d-flex justify-content-center align-items-center">
                                            <select name="partial_payment_choice" class="partial-delivered-input">
                                                <option value="customer"
                                                    {{ $order->partial_payment_choice == 'customer' ? 'selected' : '' }}>
                                                    Customer
                                                </option>
                                                <option value="admin"
                                                    {{ $order->partial_payment_choice == 'admin' ? 'selected' : '' }}>
                                                    Admin
                                                </option>
                                            </select>
                                        </div>
                                    @endif
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text bg-light border-right-0 font-weight-bold px-1">
                                                ৳
                                            </span>
                                        </div>
                                        <input type="number" step="0.01"
                                            class="form-control border-left-0 courier-fee-input"
                                            data-order-id="{{ $order->id }}" value="{{ $order->courier_fee ?? 0 }}"
                                            placeholder="0.00">
                                    </div>
                                </div>
                            </td>
                            <td>
                                <select class="custom-select select-control account-select"
                                    data-order-id="{{ $order->id }}">
                                    <option value="">Select Account</option>
                                    <optgroup label="Cash Accounts">
                                        @foreach ($cashAccounts as $account)
                                            <option value="{{ $account->id }}"
                                                {{ $order->settlement_account_id == $account->id ? 'selected' : '' }}>
                                                {{ $account->name }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Bank Accounts">
                                        @foreach ($bankAccounts as $account)
                                            <option value="{{ $account->id }}"
                                                {{ $order->settlement_account_id == $account->id ? 'selected' : '' }}>
                                                {{ $account->name }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Mobile Banking">
                                        @foreach ($mobileBankingAccounts as $account)
                                            <option value="{{ $account->id }}"
                                                {{ $order->settlement_account_id == $account->id ? 'selected' : '' }}>
                                                {{ $account->name }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                </select>
                            </td>
                            <td>{{ ucfirst($order->courier_name ?? 'N/A') }}</td>
                            <td class="align-middle">

                                <div class="d-flex align-items-center">

                                    <!-- Details Link -->
                                    <a href="" class="details-link mr-2">
                                        <i class="fas fa-eye mr-1"></i> Details
                                    </a>

                                    @if ($order->settlement_status == 'true')
                                        <!-- Settled Button -->
                                        <button class="btn settled-btn" disabled>
                                            <i class="fas fa-check-circle mr-1"></i>
                                            Settled
                                        </button>

                                        <!-- Settlement Info -->
                                        @if ($order->settlement)
                                            <div class="settlement-info mt-2">
                                                <span class="label-text">Settlement ID</span>
                                                <div class="settlement-no">
                                                    #{{ $order->settlement->settlement_no ?? 'N/A' }}
                                                </div>
                                            </div>
                                        @endif
                                    @else
                                        <!-- Settle Button -->
                                        <button class="btn settle-btn settle-order-btn"
                                            data-order-id="{{ $order->id }}">
                                            <i class="fas fa-money-bill-wave mr-1"></i>
                                            Settle Now
                                        </button>
                                    @endif

                                </div>

                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-5">
                                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                <p class="mb-0">No courier orders found</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="table-footer d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">

                <div class="footer-text text-center text-md-start">
                    SHOWING {{ $orders->count() }} OF {{ $orders->count() }} INVOICES
                </div>

                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <button class="pagination-btn" onclick="previousPage()">
                        Previous
                    </button>

                    <button class="pagination-btn active">
                        1
                    </button>

                    <button class="pagination-btn" onclick="nextPage()">
                        Next
                    </button>
                </div>

            </div>
        </div>
    </div>

    <script>
        // Function to calculate settlement fee based on your formula
        // settlementFee = ((due_amount - courier_fee) * settlement_charge) / 100
        function calculateSettlementFee(dueAmount, courierFee, settlementCharge) {
            let amountAfterCourierFee = dueAmount - parseFloat(courierFee || 0);
            let settlementFee = (amountAfterCourierFee * settlementCharge) / 100;
            return settlementFee > 0 ? settlementFee : 0;
        }

        // Update settlement fee when courier fee changes (keyup event) - ALWAYS enabled
        document.querySelectorAll('.courier-fee-input').forEach(input => {
            input.addEventListener('keyup', function() {
                let orderId = this.dataset.orderId;
                let row = this.closest('tr');
                let dueAmount = parseFloat(row.dataset.dueAmount);
                let settlementCharge = parseFloat(row.dataset.settlementCharge);
                let courierFee = parseFloat(this.value) || 0;


                // Calculate settlement fee using the formula
                let settlementFee = calculateSettlementFee(dueAmount, courierFee, settlementCharge);

                // Update settlement fee display
                let settlementFeeCell = row.querySelector('.settlement-fee-cell');
                if (settlementFeeCell) {
                    settlementFeeCell.innerHTML = '৳' + settlementFee.toFixed(2);
                }

                // Store calculated fee for settlement
                row.dataset.currentSettlementFee = settlementFee;
            });

            // Trigger initial calculation if there's a default value
            if (input.value && parseFloat(input.value) > 0) {
                input.dispatchEvent(new Event('keyup'));
            }
        });

        // Settle order functionality - ONLY for orders with settlement_status == false
        document.querySelectorAll('.settle-order-btn').forEach(button => {
            button.addEventListener('click', function() {
                let orderId = this.dataset.orderId;
                let row = this.closest('tr');
                let courierFeeInput = row.querySelector('.courier-fee-input');
                let courierFee = courierFeeInput ? parseFloat(courierFeeInput.value) || 0 : 0;
                let accountSelect = row.querySelector('.account-select');
                let accountId = accountSelect ? accountSelect.value : '';
                let courierName = row.querySelector('td:nth-child(10)').innerText.trim();
                let dueAmount = parseFloat(row.dataset.dueAmount);
                let settlementCharge = parseFloat(row.dataset.settlementCharge);
                let partialDropdown = row.querySelector('.partial-delivered-input');
                let partialPaymentChoice = partialDropdown ? partialDropdown.value : null;

                // Calculate settlement fee using the formula
                let settlementFee = calculateSettlementFee(dueAmount, courierFee, settlementCharge);

                // Validate account selection
                if (!accountId) {
                    toastr.error('Please select an account');
                    return;
                }

                // Validate courier fee is not negative
                if (courierFee < 0) {
                    toastr.error('Courier fee cannot be negative');
                    return;
                }

                // Show confirmation with details
                if (confirm('Are you sure you want to settle this order?\n\n' +
                        'Order #: ' + row.querySelector('.invoice-badge').innerText + '\n' +
                        'Due Amount: ৳' + dueAmount.toFixed(2) + '\n' +
                        'Courier Fee: ৳' + courierFee.toFixed(2) + '\n' +
                        'Amount after courier fee: ৳' + (dueAmount - courierFee).toFixed(2) + '\n' +
                        'Settlement Charge: ' + settlementCharge + '%\n' +
                        'Settlement Fee: ৳' + settlementFee.toFixed(2) + '\n\n' +
                        'Click OK to confirm settlement')) {

                    // Disable button to prevent double submission
                    let settleBtn = this;
                    settleBtn.disabled = true;
                    settleBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> PROCESSING...';

                    fetch('{{ route('courier-settlement.settle') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                order_id: orderId,
                                courier_fee: courierFee,
                                account_id: accountId,
                                courier_name: courierName,
                                settlement_fee: settlementFee,
                                due_amount: dueAmount,
                                settlement_charge: settlementCharge,
                                partial_payment_choice: partialPaymentChoice
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                toastr.success('Order settled successfully! Settlement #: ' + data
                                    .settlement_no);
                                setTimeout(() => {
                                    location.reload();
                                }, 1500);
                            } else {
                                toastr.error('Failed to settle order: ' + data.message);
                                settleBtn.disabled = false;
                                settleBtn.innerHTML =
                                    '<i class="fas fa-money-bill-wave mr-1"></i> SETTLE NOW';
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            toastr.error('An error occurred while settling the order');
                            settleBtn.disabled = false;
                            settleBtn.innerHTML =
                                '<i class="fas fa-money-bill-wave mr-1"></i> SETTLE NOW';
                        });
                }
            });
        });

        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            let searchValue = this.value.toLowerCase();
            let rows = document.querySelectorAll('#settlementTable tbody tr.order-row');

            rows.forEach(row => {
                let text = row.textContent.toLowerCase();
                if (text.includes(searchValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Status filter
        document.getElementById('statusFilter').addEventListener('change', function() {
            let status = this.value;
            let rows = document.querySelectorAll('#settlementTable tbody tr.order-row');

            rows.forEach(row => {
                if (status === '' || row.dataset.paymentStatus === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // PDF Export functionality with filters
        document.getElementById('exportPDFBtn').addEventListener('click', function() {
            let searchValue = document.getElementById('searchInput').value;
            let statusValue = document.getElementById('statusFilter').value;

            let exportBtn = this;
            let originalHtml = exportBtn.innerHTML;
            exportBtn.disabled = true;
            exportBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Generating PDF...';

            // Build URL with filters
            let url = '{{ route('courier-settlement.export-pdf') }}';
            let params = [];

            if (searchValue) params.push('search=' + encodeURIComponent(searchValue));
            if (statusValue && statusValue !== '') params.push('payment_status=' + encodeURIComponent(statusValue));

            if (params.length > 0) {
                url += '?' + params.join('&');
            }

            window.location.href = url;

            setTimeout(() => {
                exportBtn.disabled = false;
                exportBtn.innerHTML = originalHtml;
            }, 2000);
        });

        function previousPage() {
            console.log('Previous page');
        }

        function nextPage() {
            console.log('Next page');
        }
    </script>
@endsection
