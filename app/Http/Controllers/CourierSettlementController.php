<?php

namespace App\Http\Controllers;

use App\Models\AccountStatementLog;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\ChartOfAccount;
use App\Models\SteadfastSetting;
use App\Models\PathaoCourierSetting;
use App\Models\CourierSettlement;
use App\Models\CourierSettlementDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Mpdf\Mpdf;
use App\Models\PurchaseProduct;

class CourierSettlementController extends Controller
{

  public function details($id)
    {
        $settlement = CourierSettlement::with('settlementDetails')
                        ->findOrFail($id);

        return view('backend.accounts.customer_payments', compact('settlement'));
    }
    public function index()
    {
        // Get orders where courier_name is not null
        $orders = Order::whereNotNull('courier_name')
            ->orderBy('created_at', 'desc')
            ->get();

        // Get accounts from chart_of_accounts table
        $cashAccounts = ChartOfAccount::where('sub_type', 'cash')
            ->where('status', 'active')
            ->get();

        $bankAccounts = ChartOfAccount::where('sub_type', 'bank')
            ->where('status', 'active')
            ->get();

        $mobileBankingAccounts = ChartOfAccount::where('sub_type', 'mobile_bank')
            ->where('status', 'active')
            ->get();

        // Get courier settings
        $steadfast = SteadfastSetting::first();
        $pathao = PathaoCourierSetting::first();

        return view('backend.courier_settlement.index', compact(
            'orders',
            'cashAccounts',
            'bankAccounts',
            'mobileBankingAccounts',
            'steadfast',
            'pathao'
        ));
    }

    public function exportPDF(Request $request)
    {
        try {
            // Build query with filters
            $query = Order::whereNotNull('courier_name');

            // Apply search filter
            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'LIKE', "%{$search}%")
                        ->orWhere('shipping_address', 'LIKE', "%{$search}%");
                });
            }

            // Apply status filter
            if ($request->has('payment_status') && !empty($request->payment_status)) {
                if ($request->payment_status == 'paid') {
                    $query->where('payment_status', 'paid');
                } elseif ($request->payment_status == 'unpaid') {
                    $query->where('payment_status', 'unpaid')
                        ->where('partial_paid_amount', '<=', 0);
                } elseif ($request->payment_status == 'partial') {
                    $query->where('partial_paid_amount', '>', 0);
                }
            }

            $orders = $query->orderBy('created_at', 'desc')->get();

            // Calculate totals
            $totals = [
                'due_amount' => 0,
                'courier_fee' => 0,
                'settlement_fee' => 0,
                'settled_count' => 0,
                'unsettled_count' => 0,
                'net_payable' => 0
            ];

            foreach ($orders as $order) {
                $totals['due_amount'] += $order->due_amount;
                $totals['courier_fee'] += $order->courier_fee ?? 0;
                $totals['settlement_fee'] += $order->settlement_fee ?? 0;

                if ($order->settlement_status == 'true') {
                    $totals['settled_count']++;
                } else {
                    $totals['unsettled_count']++;
                }

                $totals['net_payable'] += ($order->due_amount - ($order->settlement_fee ?? 0) - ($order->courier_fee ?? 0));
            }

            // Filters for display
            $filters = [
                'search' => $request->search,
                'payment_status' => $request->payment_status
            ];

            // Generate PDF
            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4-L',
                'margin_left' => 10,
                'margin_right' => 10,
                'margin_top' => 10,
                'margin_bottom' => 10,
                'margin_header' => 5,
                'margin_footer' => 5
            ]);

            // Set header
            $mpdf->SetHTMLHeader('
                <div style="text-align: right; font-size: 8px; color: #6b7280; border-bottom: 1px solid #e5e7eb; padding-bottom: 5px;">
                    Courier Settlement Report | Page {PAGENO}
                </div>
            ');

            // Load view and generate PDF
            $html = view('backend.courier_settlement.export_pdf', compact('orders', 'totals', 'filters'))->render();
            $mpdf->WriteHTML($html);

            // Download PDF
            $filename = 'courier_settlement_report_' . date('Y-m-d_H-i-s') . '.pdf';
            $mpdf->Output($filename, 'D');
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate PDF: ' . $e->getMessage()
            ]);
        }
    }

    
   

//     public function settle(Request $request)
// {
//     $request->validate([
//         'order_id' => 'required|exists:orders,id',
//         'courier_fee' => 'required|numeric|min:0',
//         'account_id' => 'required|exists:chart_of_accounts,id',
//         'courier_name' => 'required',
//         'settlement_fee' => 'required|numeric',
//         'due_amount' => 'required|numeric',
//         'settlement_charge' => 'required|numeric'
//     ]);

//     try {
//         DB::beginTransaction();

//         $order = Order::findOrFail($request->order_id);
//         $account = ChartOfAccount::findOrFail($request->account_id);

//         // Check if already settled
//         if ($order->settlement_status == 'true' || $order->settlement_status == 1) {
//             return response()->json([
//                 'success' => false,
//                 'message' => 'This order has already been settled'
//             ]);
//         }

//         // Check if order is paid and delivered
//         $isPaidAndDelivered = ($order->payment_status == 'paid' && $order->courier_status == 'delivered');

//         // Calculate total shipping cost from order details
//         $orderDetail = OrderDetail::where('order_id', $order->id)->first();
//         $totalShippingCost = $orderDetail ? $orderDetail->shipping_cost : 0;

//         $totalAmount = $order->due_amount;
//         $courierFee = $request->courier_fee;
//         $settlementFee = $request->settlement_fee;
//         $settlementCharge = $request->settlement_charge;

//         // Calculate net amount to add to selected account
//         $netAmount = $totalAmount - ($settlementFee + $courierFee);

//         // Calculate courier income/loss
//         $courierIncomeAmount = $totalShippingCost - ($courierFee + $settlementFee);

//         // Calculate sales amount based on profit/loss
//         $baseSalesAmount = $totalAmount - $totalShippingCost;

//         if ($isPaidAndDelivered) {
//             if ($courierIncomeAmount > 0) {
//                 // POSITIVE: Add courier income to sales
//                 $salesAmount = $baseSalesAmount + $courierIncomeAmount;
//             } else {
//                 // NEGATIVE: Keep sales at base amount, loss goes to Bad Debt Expense
//                 $salesAmount = $baseSalesAmount;
//             }
//         } else {
//             // Not paid & delivered: Just base sales
//             $salesAmount = $baseSalesAmount;
//         }

//         // Create settlement record
//         $settlement = CourierSettlement::create([
//             'settlement_no' => CourierSettlement::generateSettlementNo(),
//             'order_id' => $order->id,
//             'user_id' => Auth::id(),
//             'courier_name' => $order->courier_name,
//             'total_amount' => $totalAmount,
//             'courier_fee' => $courierFee,
//             'settlement_fee' => $settlementFee,
//             'settlement_charge_percentage' => $settlementCharge,
//             'net_payable' => $netAmount,
//             'account_id' => $account->id,
//             'account_name' => $account->name,
//             'status' => 'settled',
//             'settlement_date' => now(),
//             'notes' => 'Settled via courier settlement system. Courier fee: $' . $courierFee . ', Settlement fee: $' . $settlementFee . ', Net amount: $' . $netAmount
//         ]);

//         // Get order details and save to settlement details
//         $orderDetails = OrderDetail::where('order_id', $order->id)->get();

//         foreach ($orderDetails as $detail) {
//             CourierSettlementDetail::create([
//                 'courier_settlement_id' => $settlement->id,
//                 'order_detail_id' => $detail->id,
//                 'product_id' => $detail->product_id,
//                 'product_name' => $detail->product->name ?? 'Product-' . $detail->product_id,
//                 'quantity' => $detail->quantity,
//                 'price' => $detail->price,
//                 'selling_price' => $detail->selling_price,
//                 'buying_price' => $detail->buying_price,
//                 'profit' => $detail->profit,
//                 'cost_price' => $detail->cost_price,
//                 'tax' => $detail->tax,
//                 'shipping_cost' => $detail->shipping_cost,
//                 'payment_status' => $detail->payment_status,
//                 'delivery_status' => $detail->delivery_status
//             ]);
//         }

//         // Update order with settlement information
//         $order->settlement_status = 'true';
//         $order->settlement_fee = $settlementFee;
//         $order->courier_fee = $courierFee;
//         $order->settlement_date = now();
//         $order->settlement_account_id = $account->id;
//         $order->save();

//         // ==========================================
//         // ACCOUNTING ENTRIES WITH STATEMENT LOGS
//         // ==========================================
//         $transactionDate = now()->toDateString();
//         $referenceNo = $settlement->settlement_no;

//         // 1. DEDUCT from ACCOUNTS RECEIVABLE (due_amount)
//         $accountsReceivable = ChartOfAccount::getAccountsReceivable();
//         if (!$accountsReceivable) {
//             throw new \Exception('Accounts Receivable account not found');
//         }

//         $oldReceivableBalance = $accountsReceivable->current_balance;
//         $accountsReceivable->current_balance -= $totalAmount;
//         $accountsReceivable->save();

//         // Statement log for Accounts Receivable (credit - reduce asset)
//         $this->insertSettlementStatementLog(
//             $accountsReceivable->id,
//             $transactionDate,
//             $referenceNo,
//             'courier_settlement',
//             0, // debit
//             $totalAmount, // credit (reduce receivable)
//             'Courier settlement: ' . $referenceNo . ' - Order #' . $order->code,
//             $settlement
//         );

//         // 2. ADD net amount to SELECTED ACCOUNT balance
//         $oldAccountBalance = $account->current_balance;
//         $account->current_balance += $netAmount;
//         $account->save();

//         // Statement log for selected account (debit - money received)
//         $this->insertSettlementStatementLog(
//             $account->id,
//             $transactionDate,
//             $referenceNo,
//             'courier_settlement',
//             $netAmount, // debit (money received)
//             0, // credit
//             'Courier settlement received: ' . $referenceNo . ' - Order #' . $order->code,
//             $settlement
//         );

//         // 3. UPDATE COURIER FEE EXPENSE account (debit - increase expense)
//         $courierExpenseAccount = ChartOfAccount::getCourierFeeExpenseAccount();
//         if (!$courierExpenseAccount) {
//             $courierExpenseAccount = ChartOfAccount::create([
//                 'name' => 'Courier Fee Expense',
//                 'code' => '5-51003',
//                 'type' => 'expense',
//                 'sub_type' => 'expense',
//                 'status' => 'active',
//                 'is_deleted' => 0,
//                 'current_balance' => 0,
//                 'opening_balance' => 0
//             ]);
//         }
//         $oldCourierExpenseBalance = $courierExpenseAccount->current_balance;
//         $courierExpenseAccount->current_balance += $courierFee;
//         $courierExpenseAccount->save();

//         // Statement log for Courier Fee Expense (debit - increase expense)
//         $this->insertSettlementStatementLog(
//             $courierExpenseAccount->id,
//             $transactionDate,
//             $referenceNo,
//             'courier_settlement',
//             $courierFee, // debit (increase expense)
//             0, // credit
//             'Courier fee expense: ' . $referenceNo . ' - Order #' . $order->code,
//             $settlement
//         );

//         // 4. UPDATE COURIER SETTLEMENT EXPENSE account (debit - increase expense)
//         $settlementExpenseAccount = ChartOfAccount::getCourierSettlementExpenseAccount();
//         if (!$settlementExpenseAccount) {
//             $settlementExpenseAccount = ChartOfAccount::create([
//                 'name' => 'Courier Settlement Expense',
//                 'code' => '5-51006',
//                 'type' => 'expense',
//                 'sub_type' => 'expense',
//                 'status' => 'active',
//                 'is_deleted' => 0,
//                 'current_balance' => 0,
//                 'opening_balance' => 0
//             ]);
//         }
//         $oldSettlementExpenseBalance = $settlementExpenseAccount->current_balance;
//         $settlementExpenseAccount->current_balance += $settlementFee;
//         $settlementExpenseAccount->save();

//         // Statement log for Settlement Expense (debit - increase expense)
//         $this->insertSettlementStatementLog(
//             $settlementExpenseAccount->id,
//             $transactionDate,
//             $referenceNo,
//             'courier_settlement',
//             $settlementFee, // debit (increase expense)
//             0, // credit
//             'Settlement fee expense: ' . $referenceNo . ' - Order #' . $order->code,
//             $settlement
//         );

//         // 5. UPDATE SALES account (credit - increase income)
//         $salesAccount = ChartOfAccount::getSalesAccount();
//         if (!$salesAccount) {
//             $salesAccount = ChartOfAccount::create([
//                 'name' => 'Sales',
//                 'code' => '4-41001',
//                 'type' => 'income',
//                 'sub_type' => 'sales',
//                 'status' => 'active',
//                 'is_deleted' => 0,
//                 'current_balance' => 0,
//                 'opening_balance' => 0
//             ]);
//         }
//         $oldSalesBalance = $salesAccount->current_balance;
//         $salesAccount->current_balance += $salesAmount;
//         $salesAccount->save();

//         // Statement log for Sales (credit - increase income)
//         $this->insertSettlementStatementLog(
//             $salesAccount->id,
//             $transactionDate,
//             $referenceNo,
//             'courier_settlement',
//             0, // debit
//             $salesAmount, // credit (increase income)
//             'Sales revenue from settlement: ' . $referenceNo . ' - Order #' . $order->code,
//             $settlement
//         );

//         // 6. HANDLE COURIER INCOME OR BAD DEBT EXPENSE
//         $courierIncomeData = null;
//         $badDebtData = null;

//         if ($isPaidAndDelivered) {
//             if ($courierIncomeAmount > 0) {
//                 // POSITIVE: Add to Courier Income account (credit - increase income)
//                 $courierIncomeAccount = ChartOfAccount::getCourierIncomeAccount();
//                 if (!$courierIncomeAccount) {
//                     $courierIncomeAccount = ChartOfAccount::create([
//                         'name' => 'Courier Income',
//                         'code' => '4-42001',
//                         'type' => 'income',
//                         'sub_type' => 'income',
//                         'status' => 'active',
//                         'is_deleted' => 0,
//                         'current_balance' => 0,
//                         'opening_balance' => 0
//                     ]);
//                 }
//                 $oldCourierIncomeBalance = $courierIncomeAccount->current_balance;
//                 $courierIncomeAccount->current_balance += $courierIncomeAmount;
//                 $courierIncomeAccount->save();

//                 // Statement log for Courier Income (credit - increase income)
//                 $this->insertSettlementStatementLog(
//                     $courierIncomeAccount->id,
//                     $transactionDate,
//                     $referenceNo,
//                     'courier_settlement',
//                     0, // debit
//                     $courierIncomeAmount, // credit (increase income)
//                     'Courier income from settlement: ' . $referenceNo . ' - Order #' . $order->code,
//                     $settlement
//                 );

//                 $courierIncomeData = [
//                     'id' => $courierIncomeAccount->id,
//                     'name' => $courierIncomeAccount->name,
//                     'old_balance' => number_format($oldCourierIncomeBalance, 2),
//                     'added_amount' => number_format($courierIncomeAmount, 2),
//                     'new_balance' => number_format($courierIncomeAccount->current_balance, 2)
//                 ];
//             } elseif ($courierIncomeAmount < 0) {
//                 // NEGATIVE: Add loss to Bad Debt Expense account (debit - increase expense)
//                 $badDebtAccount = ChartOfAccount::getBadDebtExpenseAccount();
//                 if (!$badDebtAccount) {
//                     $badDebtAccount = ChartOfAccount::create([
//                         'name' => 'Bad Debt Expense',
//                         'code' => '5-51001',
//                         'type' => 'expense',
//                         'sub_type' => 'expense',
//                         'status' => 'active',
//                         'is_deleted' => 0,
//                         'current_balance' => 0,
//                         'opening_balance' => 0
//                     ]);
//                 }
//                 $oldBadDebtBalance = $badDebtAccount->current_balance;
//                 $lossAmount = abs($courierIncomeAmount);
//                 $badDebtAccount->current_balance += $lossAmount; // Add as positive expense
//                 $badDebtAccount->save();

//                 // Statement log for Bad Debt Expense (debit - increase expense)
//                 $this->insertSettlementStatementLog(
//                     $badDebtAccount->id,
//                     $transactionDate,
//                     $referenceNo,
//                     'courier_settlement',
//                     $lossAmount, // debit (increase expense)
//                     0, // credit
//                     'Loss from courier settlement: ' . $referenceNo . ' - Order #' . $order->code . ' (Shipping: ' . number_format($totalShippingCost, 2) . ' - Fees: ' . number_format($courierFee + $settlementFee, 2) . ')',
//                     $settlement
//                 );

//                 $badDebtData = [
//                     'id' => $badDebtAccount->id,
//                     'name' => $badDebtAccount->name,
//                     'old_balance' => number_format($oldBadDebtBalance, 2),
//                     'added_amount' => number_format($lossAmount, 2),
//                     'new_balance' => number_format($badDebtAccount->current_balance, 2),
//                     'note' => 'Loss from courier settlement (Shipping cost ' . number_format($totalShippingCost, 2) . ' - Total fees ' . number_format($courierFee + $settlementFee, 2) . ')'
//                 ];
//             }
//         }

//         DB::commit();

//         // Prepare response
//         $responseData = [
//             'success' => true,
//             'message' => 'Order settled successfully',
//             'settlement_no' => $settlement->settlement_no,
//             'calculation' => [
//                 'total_amount' => number_format($totalAmount, 2),
//                 'total_shipping_cost' => number_format($totalShippingCost, 2),
//                 'courier_fee' => number_format($courierFee, 2),
//                 'settlement_fee' => number_format($settlementFee, 2),
//                 'net_amount_added_to_account' => number_format($netAmount, 2),
//                 'courier_income_amount' => number_format($courierIncomeAmount, 2),
//                 'base_sales_amount' => number_format($baseSalesAmount, 2),
//                 'final_sales_amount' => number_format($salesAmount, 2),
//                 'is_paid_and_delivered' => $isPaidAndDelivered
//             ],
//             'account_updates' => [
//                 'accounts_receivable' => [
//                     'id' => $accountsReceivable->id,
//                     'name' => $accountsReceivable->name,
//                     'old_balance' => number_format($oldReceivableBalance, 2),
//                     'deducted_amount' => number_format($totalAmount, 2),
//                     'new_balance' => number_format($accountsReceivable->current_balance, 2)
//                 ],
//                 'selected_account' => [
//                     'id' => $account->id,
//                     'name' => $account->name,
//                     'old_balance' => number_format($oldAccountBalance, 2),
//                     'added_amount' => number_format($netAmount, 2),
//                     'new_balance' => number_format($account->current_balance, 2)
//                 ],
//                 'sales_account' => [
//                     'id' => $salesAccount->id,
//                     'name' => $salesAccount->name,
//                     'old_balance' => number_format($oldSalesBalance, 2),
//                     'added_amount' => number_format($salesAmount, 2),
//                     'new_balance' => number_format($salesAccount->current_balance, 2)
//                 ],
//                 'courier_fee_expense' => [
//                     'id' => $courierExpenseAccount->id,
//                     'name' => $courierExpenseAccount->name,
//                     'old_balance' => number_format($oldCourierExpenseBalance, 2),
//                     'added_amount' => number_format($courierFee, 2),
//                     'new_balance' => number_format($courierExpenseAccount->current_balance, 2)
//                 ],
//                 'courier_settlement_expense' => [
//                     'id' => $settlementExpenseAccount->id,
//                     'name' => $settlementExpenseAccount->name,
//                     'old_balance' => number_format($oldSettlementExpenseBalance, 2),
//                     'added_amount' => number_format($settlementFee, 2),
//                     'new_balance' => number_format($settlementExpenseAccount->current_balance, 2)
//                 ]
//             ]
//         ];

//         if ($courierIncomeData) {
//             $responseData['account_updates']['courier_income'] = $courierIncomeData;
//         }
//         if ($badDebtData) {
//             $responseData['account_updates']['bad_debt_expense'] = $badDebtData;
//         }

//         return response()->json($responseData);
//     } catch (\Exception $e) {
//         DB::rollBack();
//         Log::error('Courier settlement error: ' . $e->getMessage());
//         return response()->json([
//             'success' => false,
//             'message' => 'Failed to settle order: ' . $e->getMessage()
//         ]);
//     }
// }

// public function settle(Request $request)
// {
//     // dd($request->all());
//     $request->validate([
//         'order_id' => 'required|exists:orders,id',
//         'courier_fee' => 'required|numeric|min:0',
//         'account_id' => 'required|exists:chart_of_accounts,id',
//         'courier_name' => 'required',
//         'settlement_fee' => 'required|numeric',
//         'due_amount' => 'required|numeric',
//         'settlement_charge' => 'required|numeric',
//         'partial_payment_choice' => 'nullable|in:customer,admin'
//     ]);

//     try {
//         DB::beginTransaction();

//         $order = Order::findOrFail($request->order_id);
//         $account = ChartOfAccount::findOrFail($request->account_id);

//         // Check if already settled
//         if ($order->settlement_status == 'true' || $order->settlement_status == 1) {
//             return response()->json([
//                 'success' => false,
//                 'message' => 'This order has already been settled'
//             ]);
//         }

//         // Check if order is paid and delivered
//         $isPaidAndDelivered = ($order->payment_status == 'paid' && $order->courier_status == 'delivered');
//         $isPartialDelivered = ($order->courier_status == 'partial_delivered');
        
//         // Calculate total shipping cost from order details
//         $orderDetail = OrderDetail::where('order_id', $order->id)->first();
//         $totalShippingCost = $orderDetail ? $orderDetail->shipping_cost : 0;

//         $totalAmount = $order->due_amount;
//         $courierFee = $request->courier_fee;
//         $settlementFee = $request->settlement_fee;
//         $settlementCharge = $request->settlement_charge;
//         $partialPaymentChoice = $request->partial_payment_choice;

//         // Calculate net amount to add to selected account
//         $netAmount = $totalAmount - ($settlementFee + $courierFee);

//         // Calculate courier income/loss
//         $courierIncomeAmount = $totalShippingCost - ($courierFee + $settlementFee);

//         // Calculate sales amount based on profit/loss
//         $baseSalesAmount = $totalAmount - $totalShippingCost;

//         if ($isPaidAndDelivered) {
//             if ($courierIncomeAmount > 0) {
//                 // POSITIVE: Add courier income to sales
//                 $salesAmount = $baseSalesAmount + $courierIncomeAmount;
//             } else {
//                 // NEGATIVE: Keep sales at base amount, loss goes to Bad Debt Expense
//                 $salesAmount = $baseSalesAmount;
//             }
//         } else {
//             // Not paid & delivered: Just base sales
//             $salesAmount = $baseSalesAmount;
//         }

//         // Create settlement record
//         $settlement = CourierSettlement::create([
//             'settlement_no' => CourierSettlement::generateSettlementNo(),
//             'order_id' => $order->id,
//             'user_id' => Auth::id(),
//             'courier_name' => $order->courier_name,
//             'total_amount' => $totalAmount,
//             'courier_fee' => $courierFee,
//             'settlement_fee' => $isPartialDelivered ? 0 : $settlementFee, // No settlement fee for partial
//             'settlement_charge_percentage' => $settlementCharge,
//             'net_payable' => $isPartialDelivered ? ($totalAmount - $courierFee) : $netAmount,
//             'account_id' => $account->id,
//             'account_name' => $account->name,
//             'status' => 'settled',
//             'settlement_date' => now(),
//             'partial_payment_choice' => $partialPaymentChoice,
//             'notes' => 'Settled via courier settlement system. Courier fee: $' . $courierFee . 
//                       ($isPartialDelivered ? '' : ', Settlement fee: $' . $settlementFee) . 
//                       ', Net amount: $' . ($isPartialDelivered ? ($totalAmount - $courierFee) : $netAmount) .
//                       ($partialPaymentChoice ? ', Partial payment: ' . $partialPaymentChoice : '')
//         ]);

//         // Get order details and save to settlement details
//         $orderDetails = OrderDetail::where('order_id', $order->id)->get();

//         foreach ($orderDetails as $detail) {
//             CourierSettlementDetail::create([
//                 'courier_settlement_id' => $settlement->id,
//                 'order_detail_id' => $detail->id,
//                 'product_id' => $detail->product_id,
//                 'product_name' => $detail->product->name ?? 'Product-' . $detail->product_id,
//                 'quantity' => $detail->quantity,
//                 'price' => $detail->price,
//                 'selling_price' => $detail->selling_price,
//                 'buying_price' => $detail->buying_price,
//                 'profit' => $detail->profit,
//                 'cost_price' => $detail->cost_price,
//                 'tax' => $detail->tax,
//                 'shipping_cost' => $detail->shipping_cost,
//                 'payment_status' => $detail->payment_status,
//                 'delivery_status' => $detail->delivery_status
//             ]);
//         }

//         // Update order with settlement information
//         $order->settlement_status = 'true';
//         $order->settlement_fee = $isPartialDelivered ? 0 : $settlementFee; // No settlement fee for partial
//         $order->courier_fee = $courierFee;
//         $order->settlement_date = now();
//         $order->settlement_account_id = $account->id;
//         $order->partial_payment_choice = $partialPaymentChoice;
//         $order->save();

//         // ==========================================
//         // ACCOUNTING ENTRIES WITH STATEMENT LOGS
//         // ==========================================
//         $transactionDate = now()->toDateString();
//         $referenceNo = $settlement->settlement_no;

//         // 1. DEDUCT from ACCOUNTS RECEIVABLE (due_amount)
//         $accountsReceivable = ChartOfAccount::getAccountsReceivable();
//         if (!$accountsReceivable) {
//             throw new \Exception('Accounts Receivable account not found');
//         }

//         $oldReceivableBalance = $accountsReceivable->current_balance;
//         $accountsReceivable->current_balance -= $totalAmount;
//         $accountsReceivable->save();

//         // Statement log for Accounts Receivable (credit - reduce asset)
//         $this->insertSettlementStatementLog(
//             $accountsReceivable->id,
//             $transactionDate,
//             $referenceNo,
//             'courier_settlement',
//             0, // debit
//             $totalAmount, // credit (reduce receivable)
//             'Courier settlement: ' . $referenceNo . ' - Order #' . $order->code,
//             $settlement
//         );

//         // Handle partial payment differently
//         if ($isPartialDelivered && $partialPaymentChoice == 'customer') {
//             // Customer pays for partial delivery
//             // Calculate profit/loss on courier fee vs shipping cost
//             $courierDifference = $totalShippingCost - $courierFee;
            
//             if ($courierDifference > 0) {
//                 // Profit: Add ONLY the profit to selected account
//                 $profitAmount = $courierDifference;
//                 $oldAccountBalance = $account->current_balance;
//                 $account->current_balance += $profitAmount;
//                 $account->save();

//                 // Statement log for selected account (debit - money received)
//                 $this->insertSettlementStatementLog(
//                     $account->id,
//                     $transactionDate,
//                     $referenceNo,
//                     'courier_settlement',
//                     $profitAmount, // debit (money received)
//                     0, // credit
//                     'Partial delivery profit: ' . $referenceNo . ' - Order #' . $order->code . ' (Shipping: ' . number_format($totalShippingCost, 2) . ' - Courier fee: ' . number_format($courierFee, 2) . ')',
//                     $settlement
//                 );

//                 // Add profit to Courier Income account
//                 $courierIncomeAccount = ChartOfAccount::getCourierIncomeAccount();
//                 if (!$courierIncomeAccount) {
//                     $courierIncomeAccount = ChartOfAccount::create([
//                         'name' => 'Courier Income',
//                         'code' => '4-42001',
//                         'type' => 'income',
//                         'sub_type' => 'income',
//                         'status' => 'active',
//                         'is_deleted' => 0,
//                         'current_balance' => 0,
//                         'opening_balance' => 0
//                     ]);
//                 }
//                 $oldCourierIncomeBalance = $courierIncomeAccount->current_balance;
//                 $courierIncomeAccount->current_balance += $profitAmount;
//                 $courierIncomeAccount->save();

//                 // Statement log for Courier Income
//                 $this->insertSettlementStatementLog(
//                     $courierIncomeAccount->id,
//                     $transactionDate,
//                     $referenceNo,
//                     'courier_settlement',
//                     0, // debit
//                     $profitAmount, // credit (increase income)
//                     'Partial delivery profit: ' . $referenceNo . ' - Order #' . $order->code,
//                     $settlement
//                 );

//                 $courierIncomeData = [
//                     'id' => $courierIncomeAccount->id,
//                     'name' => $courierIncomeAccount->name,
//                     'old_balance' => number_format($oldCourierIncomeBalance, 2),
//                     'added_amount' => number_format($profitAmount, 2),
//                     'new_balance' => number_format($courierIncomeAccount->current_balance, 2)
//                 ];
//             } elseif ($courierDifference < 0) {
//                 // Loss: courier_fee exceeds shipping_cost
//                 $lossAmount = abs($courierDifference);
                
//                 // Don't add to selected account, just record the loss
//                 $oldAccountBalance = $account->current_balance;
//                 $account->current_balance += $totalShippingCost; // Only add shipping cost to account
//                 $account->save();

//                 // Statement log for selected account
//                 $this->insertSettlementStatementLog(
//                     $account->id,
//                     $transactionDate,
//                     $referenceNo,
//                     'courier_settlement',
//                     $totalShippingCost, // debit (money received for shipping)
//                     0, // credit
//                     'Partial delivery shipping cost received: ' . $referenceNo . ' - Order #' . $order->code,
//                     $settlement
//                 );
                
//                 $badDebtAccount = ChartOfAccount::getBadDebtExpenseAccount();
//                 if (!$badDebtAccount) {
//                     $badDebtAccount = ChartOfAccount::create([
//                         'name' => 'Bad Debt Expense',
//                         'code' => '5-51001',
//                         'type' => 'expense',
//                         'sub_type' => 'expense',
//                         'status' => 'active',
//                         'is_deleted' => 0,
//                         'current_balance' => 0,
//                         'opening_balance' => 0
//                     ]);
//                 }
//                 $oldBadDebtBalance = $badDebtAccount->current_balance;
//                 $badDebtAccount->current_balance += $lossAmount;
//                 $badDebtAccount->save();

//                 // Statement log for Bad Debt Expense
//                 $this->insertSettlementStatementLog(
//                     $badDebtAccount->id,
//                     $transactionDate,
//                     $referenceNo,
//                     'courier_settlement',
//                     $lossAmount, // debit (increase expense)
//                     0, // credit
//                     'Loss from partial delivery: ' . $referenceNo . ' - Order #' . $order->code,
//                     $settlement
//                 );

//                 $badDebtData = [
//                     'id' => $badDebtAccount->id,
//                     'name' => $badDebtAccount->name,
//                     'old_balance' => number_format($oldBadDebtBalance, 2),
//                     'added_amount' => number_format($lossAmount, 2),
//                     'new_balance' => number_format($badDebtAccount->current_balance, 2),
//                     'note' => 'Loss from partial delivery'
//                 ];
//             } else {
//                 // Equal: shipping_cost == courier_fee
//                 $oldAccountBalance = $account->current_balance;
//                 // No profit, no loss - don't change account balance
//             }
//         } elseif ($isPartialDelivered && $partialPaymentChoice == 'admin') {
//             // Admin pays for partial delivery - deduct from selected account
//             $oldAccountBalance = $account->current_balance;
            
//             // Admin bears the cost, deduct courier fee from account
//             $adminCost = $courierFee;
//             $account->current_balance -= $adminCost;
//             $account->save();

//             // Statement log for selected account (credit - money paid by admin)
//             $this->insertSettlementStatementLog(
//                 $account->id,
//                 $transactionDate,
//                 $referenceNo,
//                 'courier_settlement',
//                 0, // debit
//                 $adminCost, // credit (money paid out)
//                 'Admin paid courier fee for partial delivery: ' . $referenceNo . ' - Order #' . $order->code,
//                 $settlement
//             );

//             // Add to Bad Debt Expense
//             $badDebtAccount = ChartOfAccount::getBadDebtExpenseAccount();
//             if (!$badDebtAccount) {
//                 $badDebtAccount = ChartOfAccount::create([
//                     'name' => 'Bad Debt Expense',
//                     'code' => '5-51001',
//                     'type' => 'expense',
//                     'sub_type' => 'expense',
//                     'status' => 'active',
//                     'is_deleted' => 0,
//                     'current_balance' => 0,
//                     'opening_balance' => 0
//                 ]);
//             }
//             $oldBadDebtBalance = $badDebtAccount->current_balance;
//             $badDebtAccount->current_balance += $adminCost;
//             $badDebtAccount->save();

//             // Statement log for Bad Debt Expense
//             $this->insertSettlementStatementLog(
//                 $badDebtAccount->id,
//                 $transactionDate,
//                 $referenceNo,
//                 'courier_settlement',
//                 $adminCost, // debit (increase expense)
//                 0, // credit
//                 'Admin paid for partial delivery settlement: ' . $referenceNo . ' - Order #' . $order->code,
//                 $settlement
//             );

//             $badDebtData = [
//                 'id' => $badDebtAccount->id,
//                 'name' => $badDebtAccount->name,
//                 'old_balance' => number_format($oldBadDebtBalance, 2),
//                 'added_amount' => number_format($adminCost, 2),
//                 'new_balance' => number_format($badDebtAccount->current_balance, 2),
//                 'note' => 'Admin paid for partial delivery settlement'
//             ];
//         } else {
//             // Normal settlement flow (full delivery)
//             // 2. ADD net amount to SELECTED ACCOUNT balance
//             $oldAccountBalance = $account->current_balance;
//             $account->current_balance += $netAmount;
//             $account->save();

//             // Statement log for selected account (debit - money received)
//             $this->insertSettlementStatementLog(
//                 $account->id,
//                 $transactionDate,
//                 $referenceNo,
//                 'courier_settlement',
//                 $netAmount, // debit (money received)
//                 0, // credit
//                 'Courier settlement received: ' . $referenceNo . ' - Order #' . $order->code,
//                 $settlement
//             );

//             // 4. UPDATE COURIER SETTLEMENT EXPENSE account (debit - increase expense) - ONLY for full delivery
//             $settlementExpenseAccount = ChartOfAccount::getCourierSettlementExpenseAccount();
//             if (!$settlementExpenseAccount) {
//                 $settlementExpenseAccount = ChartOfAccount::create([
//                     'name' => 'Courier Settlement Expense',
//                     'code' => '5-51006',
//                     'type' => 'expense',
//                     'sub_type' => 'expense',
//                     'status' => 'active',
//                     'is_deleted' => 0,
//                     'current_balance' => 0,
//                     'opening_balance' => 0
//                 ]);
//             }
//             $oldSettlementExpenseBalance = $settlementExpenseAccount->current_balance;
//             $settlementExpenseAccount->current_balance += $settlementFee;
//             $settlementExpenseAccount->save();

//             // Statement log for Settlement Expense (debit - increase expense)
//             $this->insertSettlementStatementLog(
//                 $settlementExpenseAccount->id,
//                 $transactionDate,
//                 $referenceNo,
//                 'courier_settlement',
//                 $settlementFee, // debit (increase expense)
//                 0, // credit
//                 'Settlement fee expense: ' . $referenceNo . ' - Order #' . $order->code,
//                 $settlement
//             );
//         }

//         // 3. UPDATE COURIER FEE EXPENSE account (debit - increase expense) - ALWAYS do this
//         $courierExpenseAccount = ChartOfAccount::getCourierFeeExpenseAccount();
//         if (!$courierExpenseAccount) {
//             $courierExpenseAccount = ChartOfAccount::create([
//                 'name' => 'Courier Fee Expense',
//                 'code' => '5-51003',
//                 'type' => 'expense',
//                 'sub_type' => 'expense',
//                 'status' => 'active',
//                 'is_deleted' => 0,
//                 'current_balance' => 0,
//                 'opening_balance' => 0
//             ]);
//         }
//         $oldCourierExpenseBalance = $courierExpenseAccount->current_balance;
//         $courierExpenseAccount->current_balance += $courierFee;
//         $courierExpenseAccount->save();

//         // Statement log for Courier Fee Expense (debit - increase expense)
//         $this->insertSettlementStatementLog(
//             $courierExpenseAccount->id,
//             $transactionDate,
//             $referenceNo,
//             'courier_settlement',
//             $courierFee, // debit (increase expense)
//             0, // credit
//             'Courier fee expense: ' . $referenceNo . ' - Order #' . $order->code,
//             $settlement
//         );

//         // 5. UPDATE SALES account (credit - increase income)
//         $salesAccount = ChartOfAccount::getSalesAccount();
//         if (!$salesAccount) {
//             $salesAccount = ChartOfAccount::create([
//                 'name' => 'Sales',
//                 'code' => '4-41001',
//                 'type' => 'income',
//                 'sub_type' => 'sales',
//                 'status' => 'active',
//                 'is_deleted' => 0,
//                 'current_balance' => 0,
//                 'opening_balance' => 0
//             ]);
//         }
//         $oldSalesBalance = $salesAccount->current_balance;
//         $salesAccount->current_balance += $salesAmount;
//         $salesAccount->save();

//         // Statement log for Sales (credit - increase income)
//         $this->insertSettlementStatementLog(
//             $salesAccount->id,
//             $transactionDate,
//             $referenceNo,
//             'courier_settlement',
//             0, // debit
//             $salesAmount, // credit (increase income)
//             'Sales revenue from settlement: ' . $referenceNo . ' - Order #' . $order->code,
//             $settlement
//         );

//         // 6. HANDLE COURIER INCOME OR BAD DEBT EXPENSE (for non-partial or paid & delivered)
//         $courierIncomeData = $courierIncomeData ?? null;
//         $badDebtData = $badDebtData ?? null;

//         if (!$isPartialDelivered && $isPaidAndDelivered) {
//             if ($courierIncomeAmount > 0) {
//                 // POSITIVE: Add to Courier Income account (credit - increase income)
//                 $courierIncomeAccount = ChartOfAccount::getCourierIncomeAccount();
//                 if (!$courierIncomeAccount) {
//                     $courierIncomeAccount = ChartOfAccount::create([
//                         'name' => 'Courier Income',
//                         'code' => '4-42001',
//                         'type' => 'income',
//                         'sub_type' => 'income',
//                         'status' => 'active',
//                         'is_deleted' => 0,
//                         'current_balance' => 0,
//                         'opening_balance' => 0
//                     ]);
//                 }
//                 $oldCourierIncomeBalance = $courierIncomeAccount->current_balance;
//                 $courierIncomeAccount->current_balance += $courierIncomeAmount;
//                 $courierIncomeAccount->save();

//                 // Statement log for Courier Income (credit - increase income)
//                 $this->insertSettlementStatementLog(
//                     $courierIncomeAccount->id,
//                     $transactionDate,
//                     $referenceNo,
//                     'courier_settlement',
//                     0, // debit
//                     $courierIncomeAmount, // credit (increase income)
//                     'Courier income from settlement: ' . $referenceNo . ' - Order #' . $order->code,
//                     $settlement
//                 );

//                 $courierIncomeData = [
//                     'id' => $courierIncomeAccount->id,
//                     'name' => $courierIncomeAccount->name,
//                     'old_balance' => number_format($oldCourierIncomeBalance, 2),
//                     'added_amount' => number_format($courierIncomeAmount, 2),
//                     'new_balance' => number_format($courierIncomeAccount->current_balance, 2)
//                 ];
//             } elseif ($courierIncomeAmount < 0) {
//                 // NEGATIVE: Add loss to Bad Debt Expense account (debit - increase expense)
//                 $badDebtAccount = ChartOfAccount::getBadDebtExpenseAccount();
//                 if (!$badDebtAccount) {
//                     $badDebtAccount = ChartOfAccount::create([
//                         'name' => 'Bad Debt Expense',
//                         'code' => '5-51001',
//                         'type' => 'expense',
//                         'sub_type' => 'expense',
//                         'status' => 'active',
//                         'is_deleted' => 0,
//                         'current_balance' => 0,
//                         'opening_balance' => 0
//                     ]);
//                 }
//                 $oldBadDebtBalance = $badDebtAccount->current_balance;
//                 $lossAmount = abs($courierIncomeAmount);
//                 $badDebtAccount->current_balance += $lossAmount; // Add as positive expense
//                 $badDebtAccount->save();

//                 // Statement log for Bad Debt Expense (debit - increase expense)
//                 $this->insertSettlementStatementLog(
//                     $badDebtAccount->id,
//                     $transactionDate,
//                     $referenceNo,
//                     'courier_settlement',
//                     $lossAmount, // debit (increase expense)
//                     0, // credit
//                     'Loss from courier settlement: ' . $referenceNo . ' - Order #' . $order->code . ' (Shipping: ' . number_format($totalShippingCost, 2) . ' - Fees: ' . number_format($courierFee + $settlementFee, 2) . ')',
//                     $settlement
//                 );

//                 $badDebtData = [
//                     'id' => $badDebtAccount->id,
//                     'name' => $badDebtAccount->name,
//                     'old_balance' => number_format($oldBadDebtBalance, 2),
//                     'added_amount' => number_format($lossAmount, 2),
//                     'new_balance' => number_format($badDebtAccount->current_balance, 2),
//                     'note' => 'Loss from courier settlement (Shipping cost ' . number_format($totalShippingCost, 2) . ' - Total fees ' . number_format($courierFee + $settlementFee, 2) . ')'
//                 ];
//             }
//         }

//         DB::commit();

//         // Prepare response
//         $responseData = [
//             'success' => true,
//             'message' => 'Order settled successfully',
//             'settlement_no' => $settlement->settlement_no,
//             'calculation' => [
//                 'total_amount' => number_format($totalAmount, 2),
//                 'total_shipping_cost' => number_format($totalShippingCost, 2),
//                 'courier_fee' => number_format($courierFee, 2),
//                 'settlement_fee' => number_format($isPartialDelivered ? 0 : $settlementFee, 2),
//                 'net_amount' => number_format($isPartialDelivered ? ($totalAmount - $courierFee) : $netAmount, 2),
//                 'courier_income_amount' => number_format($courierIncomeAmount, 2),
//                 'base_sales_amount' => number_format($baseSalesAmount, 2),
//                 'final_sales_amount' => number_format($salesAmount, 2),
//                 'is_paid_and_delivered' => $isPaidAndDelivered,
//                 'is_partial_delivered' => $isPartialDelivered,
//                 'partial_payment_choice' => $partialPaymentChoice
//             ],
//             'account_updates' => [
//                 'accounts_receivable' => [
//                     'id' => $accountsReceivable->id,
//                     'name' => $accountsReceivable->name,
//                     'old_balance' => number_format($oldReceivableBalance, 2),
//                     'deducted_amount' => number_format($totalAmount, 2),
//                     'new_balance' => number_format($accountsReceivable->current_balance, 2)
//                 ],
//                 'selected_account' => [
//                     'id' => $account->id,
//                     'name' => $account->name,
//                     'old_balance' => number_format($oldAccountBalance ?? 0, 2),
//                     'added_amount' => number_format(
//                         $isPartialDelivered && $partialPaymentChoice == 'customer' 
//                             ? ($totalShippingCost - $courierFee) 
//                             : ($isPartialDelivered && $partialPaymentChoice == 'admin' 
//                                 ? -$courierFee 
//                                 : $netAmount), 
//                         2
//                     ),
//                     'new_balance' => number_format($account->current_balance, 2)
//                 ],
//                 'sales_account' => [
//                     'id' => $salesAccount->id,
//                     'name' => $salesAccount->name,
//                     'old_balance' => number_format($oldSalesBalance, 2),
//                     'added_amount' => number_format($salesAmount, 2),
//                     'new_balance' => number_format($salesAccount->current_balance, 2)
//                 ],
//                 'courier_fee_expense' => [
//                     'id' => $courierExpenseAccount->id,
//                     'name' => $courierExpenseAccount->name,
//                     'old_balance' => number_format($oldCourierExpenseBalance, 2),
//                     'added_amount' => number_format($courierFee, 2),
//                     'new_balance' => number_format($courierExpenseAccount->current_balance, 2)
//                 ]
//             ]
//         ];

//         // Add settlement expense to response only if it was applied
//         if (!$isPartialDelivered) {
//             $responseData['account_updates']['courier_settlement_expense'] = [
//                 'id' => $settlementExpenseAccount->id,
//                 'name' => $settlementExpenseAccount->name,
//                 'old_balance' => number_format($oldSettlementExpenseBalance, 2),
//                 'added_amount' => number_format($settlementFee, 2),
//                 'new_balance' => number_format($settlementExpenseAccount->current_balance, 2)
//             ];
//         }

//         if ($courierIncomeData) {
//             $responseData['account_updates']['courier_income'] = $courierIncomeData;
//         }
//         if ($badDebtData) {
//             $responseData['account_updates']['bad_debt_expense'] = $badDebtData;
//         }

//         return response()->json($responseData);
//     } catch (\Exception $e) {
//         DB::rollBack();
//         Log::error('Courier settlement error: ' . $e->getMessage());
//         return response()->json([
//             'success' => false,
//             'message' => 'Failed to settle order: ' . $e->getMessage()
//         ]);
//     }
// }

public function settle(Request $request)
{
    $request->validate([
        'order_id' => 'required|exists:orders,id',
        'courier_fee' => 'required|numeric|min:0',
        'account_id' => 'required|exists:chart_of_accounts,id',
        'courier_name' => 'required',
        'settlement_fee' => 'required|numeric',
        'due_amount' => 'required|numeric',
        'settlement_charge' => 'required|numeric',
        'partial_payment_choice' => 'nullable|in:customer,admin'
    ]);

    try {
        DB::beginTransaction();

        $order = Order::findOrFail($request->order_id);
        $account = ChartOfAccount::findOrFail($request->account_id);

        // Check if already settled
        if ($order->settlement_status == 'true' || $order->settlement_status == 1) {
            return response()->json([
                'success' => false,
                'message' => 'This order has already been settled'
            ]);
        }

        // Check if order is paid and delivered
        $isPaidAndDelivered = ($order->payment_status == 'paid' && $order->courier_status == 'delivered');
        $isPartialDelivered = ($order->courier_status == 'partial_delivered');

        // Skip duplicate Sales/COGS/Inventory entries for POS orders (already accounted in PosUtility::orderStore)
        // AR reduction still runs for POS COD orders since PosUtility set up the receivable
        $isPosAlreadyAccounted = ($order->order_from == 'pos');
        // For selected account debit: skip only if POS and fully paid (money already collected at POS counter)
        $isPosFullyPaid = ($order->order_from == 'pos' && $order->due_amount <= 0);
        
        // Get order details
        $orderDetails = OrderDetail::where('order_id', $order->id)->get();
        
        // Calculate total shipping cost from order details
        $totalShippingCost = $orderDetails->sum('shipping_cost');

        // Calculate total COGS (Cost of Goods Sold) from order details using purchase products
        $totalCOGS = 0;
        $inventoryReductionDetails = [];
        
        foreach ($orderDetails as $detail) {
            if ($detail->purchase_id && $detail->quantity > 0) {
                // Get the purchase product to find the actual buying cost
                $purchaseProduct = PurchaseProduct::where('purchase_id', $detail->purchase_id)
                    ->where('product_id', $detail->product_id)
                    ->where('variant', $detail->variation)
                    ->first();
                
                if ($purchaseProduct) {
                    $unitCost = $purchaseProduct->buying_unit_cost;
                    $lineCOGS = $unitCost * $detail->quantity;
                    $totalCOGS += $lineCOGS;
                    
                    $inventoryReductionDetails[] = [
                        'product_id' => $detail->product_id,
                        'product_name' => $detail->product->name ?? 'Product-' . $detail->product_id,
                        'variant' => $detail->variation,
                        'quantity' => $detail->quantity,
                        'unit_cost' => $unitCost,
                        'total_cost' => $lineCOGS,
                        'purchase_id' => $detail->purchase_id
                    ];
                }
            }
        }

        $totalAmount = $order->due_amount;
        $courierFee = $request->courier_fee;
        $settlementFee = $request->settlement_fee;
        $settlementCharge = $request->settlement_charge;
        $partialPaymentChoice = $request->partial_payment_choice;

        // Calculate net amount to add to selected account
        $netAmount = $totalAmount - ($settlementFee + $courierFee);

        // Calculate courier income/loss
        $courierIncomeAmount = $totalShippingCost - ($courierFee + $settlementFee);

        // Calculate sales amount based on profit/loss
        $baseSalesAmount = $totalAmount - $totalShippingCost;

        if ($isPaidAndDelivered) {
            if ($courierIncomeAmount > 0) {
                // POSITIVE: Add courier income to sales
                $salesAmount = $baseSalesAmount + $courierIncomeAmount;
            } else {
                // NEGATIVE: Keep sales at base amount, loss goes to Bad Debt Expense
                $salesAmount = $baseSalesAmount;
            }
        } else {
            // Not paid & delivered: Just base sales
            $salesAmount = $baseSalesAmount;
        }

        // Create settlement record
        $settlement = CourierSettlement::create([
            'settlement_no' => CourierSettlement::generateSettlementNo(),
            'order_id' => $order->id,
            'user_id' => Auth::id(),
            'courier_name' => $order->courier_name,
            'total_amount' => $totalAmount,
            'courier_fee' => $courierFee,
            'settlement_fee' => $isPartialDelivered ? 0 : $settlementFee,
            'settlement_charge_percentage' => $settlementCharge,
            'net_payable' => $isPartialDelivered ? ($totalAmount - $courierFee) : $netAmount,
            'account_id' => $account->id,
            'account_name' => $account->name,
            'status' => 'settled',
            'settlement_date' => now(),
            'partial_payment_choice' => $partialPaymentChoice,
            'notes' => 'Settled via courier settlement system. Courier fee: $' . $courierFee . 
                       ($isPartialDelivered ? '' : ', Settlement fee: $' . $settlementFee) . 
                       ', Net amount: $' . ($isPartialDelivered ? ($totalAmount - $courierFee) : $netAmount) .
                       ($partialPaymentChoice ? ', Partial payment: ' . $partialPaymentChoice : '')
        ]);

        // Save settlement details
        foreach ($orderDetails as $detail) {
            CourierSettlementDetail::create([
                'courier_settlement_id' => $settlement->id,
                'order_detail_id' => $detail->id,
                'product_id' => $detail->product_id,
                'product_name' => $detail->product->name ?? 'Product-' . $detail->product_id,
                'quantity' => $detail->quantity,
                'price' => $detail->price,
                'selling_price' => $detail->selling_price,
                'buying_price' => $detail->buying_price,
                'profit' => $detail->profit,
                'cost_price' => $detail->cost_price,
                'tax' => $detail->tax,
                'shipping_cost' => $detail->shipping_cost,
                'payment_status' => $detail->payment_status,
                'delivery_status' => $detail->delivery_status
            ]);
        }

        // Update order with settlement information
        $order->settlement_status = 'true';
        $order->settlement_fee = $isPartialDelivered ? 0 : $settlementFee;
        $order->courier_fee = $courierFee;
        $order->settlement_date = now();
        $order->settlement_account_id = $account->id;
        $order->partial_payment_choice = $partialPaymentChoice;
        $order->save();

        // ==========================================
        // ACCOUNTING ENTRIES WITH STATEMENT LOGS
        // ==========================================
        $transactionDate = now()->toDateString();
        $referenceNo = $settlement->settlement_no;

        // Initialize variables that may be set inside conditional blocks
        $accountsReceivable = null;
        $oldReceivableBalance = 0;
        $inventoryData = null;
        $cogsData = null;
        $oldAccountBalance = 0;
        $oldSalesBalance = 0;
        $salesAccount = null;

        // 1. DEDUCT from ACCOUNTS RECEIVABLE (due_amount) — always runs (needed for POS COD and all orders)
        $accountsReceivable = ChartOfAccount::getAccountsReceivable();
        if (!$accountsReceivable) {
            throw new \Exception('Accounts Receivable account not found');
        }

        $oldReceivableBalance = $accountsReceivable->current_balance;
        $accountsReceivable->current_balance -= $totalAmount;
        $accountsReceivable->save();

        // Statement log for Accounts Receivable (credit - reduce asset)
        $this->insertSettlementStatementLog(
            $accountsReceivable->id,
            $transactionDate,
            $referenceNo,
            'courier_settlement',
            0,
            $totalAmount,
            'Courier settlement: ' . $referenceNo . ' - Order #' . $order->code,
            $settlement
        );

        // Skip Inventory, COGS, and Sales entries for POS orders (already accounted in PosUtility::orderStore)
        if (!$isPosAlreadyAccounted) {

        // ==========================================
        // 2. DEDUCT INVENTORY (COGS)
        // ==========================================
        $inventoryAccount = ChartOfAccount::getInventoryAccount();
        $inventoryData = null;
        
        if ($inventoryAccount && $totalCOGS > 0) {
            $oldInventoryBalance = $inventoryAccount->current_balance;
            $inventoryAccount->current_balance -= $totalCOGS;
            $inventoryAccount->save();

            // Statement log for Inventory (credit - reduce asset)
            $this->insertSettlementStatementLog(
                $inventoryAccount->id,
                $transactionDate,
                $referenceNo,
                'courier_settlement_cogs',
                0,
                $totalCOGS,
                'Inventory reduction for settlement: ' . $referenceNo . ' - Order #' . $order->code,
                $settlement
            );

            $inventoryData = [
                'id' => $inventoryAccount->id,
                'name' => $inventoryAccount->name,
                'old_balance' => number_format($oldInventoryBalance, 2),
                'deducted_amount' => number_format($totalCOGS, 2),
                'new_balance' => number_format($inventoryAccount->current_balance, 2)
            ];
        }

        // ==========================================
        // 3. UPDATE COST OF GOODS SOLD (debit - increase expense)
        // ==========================================
        $cogsAccount = ChartOfAccount::where('type', 'expense')
            ->where('sub_type', 'cost_of_sales')
            ->where('name', 'Cost of Goods Sold')
            ->first();
        
        if (!$cogsAccount) {
            $cogsAccount = ChartOfAccount::where('sub_type', 'cost_of_sales')
                ->where('status', 'active')
                ->first();
        }
        
        if (!$cogsAccount) {
            $cogsAccount = ChartOfAccount::create([
                'name' => 'Cost of Goods Sold',
                'code' => '5-51000',
                'type' => 'expense',
                'sub_type' => 'cost_of_sales',
                'status' => 'active',
                'is_deleted' => 0,
                'current_balance' => 0,
                'opening_balance' => 0
            ]);
        }
        
        $cogsData = null;
        if ($cogsAccount && $totalCOGS > 0) {
            $oldCOGSBalance = $cogsAccount->current_balance;
            $cogsAccount->current_balance += $totalCOGS;
            $cogsAccount->save();

            // Statement log for COGS (debit - increase expense)
            $this->insertSettlementStatementLog(
                $cogsAccount->id,
                $transactionDate,
                $referenceNo,
                'courier_settlement_cogs',
                $totalCOGS,
                0,
                'COGS for settlement: ' . $referenceNo . ' - Order #' . $order->code,
                $settlement
            );

            $cogsData = [
                'id' => $cogsAccount->id,
                'name' => $cogsAccount->name,
                'old_balance' => number_format($oldCOGSBalance, 2),
                'added_amount' => number_format($totalCOGS, 2),
                'new_balance' => number_format($cogsAccount->current_balance, 2)
            ];
        }

        } // end !$isPosAlreadyAccounted

        // Handle partial payment differently
        $courierIncomeData = null;
        $badDebtData = null;
        
        if ($isPartialDelivered && $partialPaymentChoice == 'customer') {
            // Customer pays for partial delivery
            $courierDifference = $totalShippingCost - $courierFee;
            
            if ($courierDifference > 0) {
                $profitAmount = $courierDifference;
                $oldAccountBalance = $account->current_balance;
                $account->current_balance += $profitAmount;
                $account->save();

                $this->insertSettlementStatementLog(
                    $account->id,
                    $transactionDate,
                    $referenceNo,
                    'courier_settlement',
                    $profitAmount,
                    0,
                    'Partial delivery profit: ' . $referenceNo . ' - Order #' . $order->code,
                    $settlement
                );

                $courierIncomeAccount = ChartOfAccount::getCourierIncomeAccount();
                if (!$courierIncomeAccount) {
                    $courierIncomeAccount = ChartOfAccount::create([
                        'name' => 'Courier Income',
                        'code' => '4-42001',
                        'type' => 'income',
                        'sub_type' => 'income',
                        'status' => 'active',
                        'is_deleted' => 0,
                        'current_balance' => 0,
                        'opening_balance' => 0
                    ]);
                }
                $oldCourierIncomeBalance = $courierIncomeAccount->current_balance;
                $courierIncomeAccount->current_balance += $profitAmount;
                $courierIncomeAccount->save();

                $this->insertSettlementStatementLog(
                    $courierIncomeAccount->id,
                    $transactionDate,
                    $referenceNo,
                    'courier_settlement',
                    0,
                    $profitAmount,
                    'Partial delivery profit: ' . $referenceNo . ' - Order #' . $order->code,
                    $settlement
                );

                $courierIncomeData = [
                    'id' => $courierIncomeAccount->id,
                    'name' => $courierIncomeAccount->name,
                    'old_balance' => number_format($oldCourierIncomeBalance, 2),
                    'added_amount' => number_format($profitAmount, 2),
                    'new_balance' => number_format($courierIncomeAccount->current_balance, 2)
                ];
            } elseif ($courierDifference < 0) {
                $lossAmount = abs($courierDifference);
                
                $oldAccountBalance = $account->current_balance;
                $account->current_balance += $totalShippingCost;
                $account->save();

                $this->insertSettlementStatementLog(
                    $account->id,
                    $transactionDate,
                    $referenceNo,
                    'courier_settlement',
                    $totalShippingCost,
                    0,
                    'Partial delivery shipping cost received: ' . $referenceNo . ' - Order #' . $order->code,
                    $settlement
                );
                
                $badDebtAccount = ChartOfAccount::getBadDebtExpenseAccount();
                if (!$badDebtAccount) {
                    $badDebtAccount = ChartOfAccount::create([
                        'name' => 'Bad Debt Expense',
                        'code' => '5-51001',
                        'type' => 'expense',
                        'sub_type' => 'expense',
                        'status' => 'active',
                        'is_deleted' => 0,
                        'current_balance' => 0,
                        'opening_balance' => 0
                    ]);
                }
                $oldBadDebtBalance = $badDebtAccount->current_balance;
                $badDebtAccount->current_balance += $lossAmount;
                $badDebtAccount->save();

                $this->insertSettlementStatementLog(
                    $badDebtAccount->id,
                    $transactionDate,
                    $referenceNo,
                    'courier_settlement',
                    $lossAmount,
                    0,
                    'Loss from partial delivery: ' . $referenceNo . ' - Order #' . $order->code,
                    $settlement
                );

                $badDebtData = [
                    'id' => $badDebtAccount->id,
                    'name' => $badDebtAccount->name,
                    'old_balance' => number_format($oldBadDebtBalance, 2),
                    'added_amount' => number_format($lossAmount, 2),
                    'new_balance' => number_format($badDebtAccount->current_balance, 2),
                    'note' => 'Loss from partial delivery'
                ];
            } else {
                $oldAccountBalance = $account->current_balance;
            }
        } elseif ($isPartialDelivered && $partialPaymentChoice == 'admin') {
            // Admin pays for partial delivery
            $oldAccountBalance = $account->current_balance;
            $adminCost = $courierFee;
            $account->current_balance -= $adminCost;
            $account->save();

            $this->insertSettlementStatementLog(
                $account->id,
                $transactionDate,
                $referenceNo,
                'courier_settlement',
                0,
                $adminCost,
                'Admin paid courier fee for partial delivery: ' . $referenceNo . ' - Order #' . $order->code,
                $settlement
            );

            $badDebtAccount = ChartOfAccount::getBadDebtExpenseAccount();
            if (!$badDebtAccount) {
                $badDebtAccount = ChartOfAccount::create([
                    'name' => 'Bad Debt Expense',
                    'code' => '5-51001',
                    'type' => 'expense',
                    'sub_type' => 'expense',
                    'status' => 'active',
                    'is_deleted' => 0,
                    'current_balance' => 0,
                    'opening_balance' => 0
                ]);
            }
            $oldBadDebtBalance = $badDebtAccount->current_balance;
            $badDebtAccount->current_balance += $adminCost;
            $badDebtAccount->save();

            $this->insertSettlementStatementLog(
                $badDebtAccount->id,
                $transactionDate,
                $referenceNo,
                'courier_settlement',
                $adminCost,
                0,
                'Admin paid for partial delivery settlement: ' . $referenceNo . ' - Order #' . $order->code,
                $settlement
            );

            $badDebtData = [
                'id' => $badDebtAccount->id,
                'name' => $badDebtAccount->name,
                'old_balance' => number_format($oldBadDebtBalance, 2),
                'added_amount' => number_format($adminCost, 2),
                'new_balance' => number_format($badDebtAccount->current_balance, 2),
                'note' => 'Admin paid for partial delivery settlement'
            ];
        } else {
            // Normal settlement flow (full delivery)

            // For POS fully-paid orders, skip crediting the account again (already done at POS)
            if (!$isPosFullyPaid) {
                $oldAccountBalance = $account->current_balance;
                $account->current_balance += $netAmount;
                $account->save();

                $this->insertSettlementStatementLog(
                    $account->id,
                    $transactionDate,
                    $referenceNo,
                    'courier_settlement',
                    $netAmount,
                    0,
                    'Courier settlement received: ' . $referenceNo . ' - Order #' . $order->code,
                    $settlement
                );
            }

            // Settlement Expense (only for full delivery) — always record
            $settlementExpenseAccount = ChartOfAccount::getCourierSettlementExpenseAccount();
            if (!$settlementExpenseAccount) {
                $settlementExpenseAccount = ChartOfAccount::create([
                    'name' => 'Courier Settlement Expense',
                    'code' => '5-51006',
                    'type' => 'expense',
                    'sub_type' => 'expense',
                    'status' => 'active',
                    'is_deleted' => 0,
                    'current_balance' => 0,
                    'opening_balance' => 0
                ]);
            }
            $oldSettlementExpenseBalance = $settlementExpenseAccount->current_balance;
            $settlementExpenseAccount->current_balance += $settlementFee;
            $settlementExpenseAccount->save();

            $this->insertSettlementStatementLog(
                $settlementExpenseAccount->id,
                $transactionDate,
                $referenceNo,
                'courier_settlement',
                $settlementFee,
                0,
                'Settlement fee expense: ' . $referenceNo . ' - Order #' . $order->code,
                $settlement
            );
        }

        // Courier Fee Expense (ALWAYS)
        $courierExpenseAccount = ChartOfAccount::getCourierFeeExpenseAccount();
        if (!$courierExpenseAccount) {
            $courierExpenseAccount = ChartOfAccount::create([
                'name' => 'Courier Fee Expense',
                'code' => '5-51003',
                'type' => 'expense',
                'sub_type' => 'expense',
                'status' => 'active',
                'is_deleted' => 0,
                'current_balance' => 0,
                'opening_balance' => 0
            ]);
        }
        $oldCourierExpenseBalance = $courierExpenseAccount->current_balance;
        $courierExpenseAccount->current_balance += $courierFee;
        $courierExpenseAccount->save();

        $this->insertSettlementStatementLog(
            $courierExpenseAccount->id,
            $transactionDate,
            $referenceNo,
            'courier_settlement',
            $courierFee,
            0,
            'Courier fee expense: ' . $referenceNo . ' - Order #' . $order->code,
            $settlement
        );

        // Sales Account — skip for POS paid orders (already credited at POS)
        if (!$isPosAlreadyAccounted) {
            $salesAccount = ChartOfAccount::getSalesAccount();
            if (!$salesAccount) {
                $salesAccount = ChartOfAccount::create([
                    'name' => 'Sales',
                    'code' => '4-41001',
                    'type' => 'income',
                    'sub_type' => 'sales',
                    'status' => 'active',
                    'is_deleted' => 0,
                    'current_balance' => 0,
                    'opening_balance' => 0
                ]);
            }
            $oldSalesBalance = $salesAccount->current_balance;
            $salesAccount->current_balance += $salesAmount;
            $salesAccount->save();

            $this->insertSettlementStatementLog(
                $salesAccount->id,
                $transactionDate,
                $referenceNo,
                'courier_settlement',
                0,
                $salesAmount,
                'Sales revenue from settlement: ' . $referenceNo . ' - Order #' . $order->code,
                $settlement
            );
        }

        // Courier Income or Bad Debt (for non-partial or paid & delivered) — skip for POS paid orders
        if (!$isPosAlreadyAccounted && !$isPartialDelivered && $isPaidAndDelivered) {
            if ($courierIncomeAmount > 0) {
                $courierIncomeAccount = ChartOfAccount::getCourierIncomeAccount();
                if (!$courierIncomeAccount) {
                    $courierIncomeAccount = ChartOfAccount::create([
                        'name' => 'Courier Income',
                        'code' => '4-42001',
                        'type' => 'income',
                        'sub_type' => 'income',
                        'status' => 'active',
                        'is_deleted' => 0,
                        'current_balance' => 0,
                        'opening_balance' => 0
                    ]);
                }
                $oldCourierIncomeBalance = $courierIncomeAccount->current_balance;
                $courierIncomeAccount->current_balance += $courierIncomeAmount;
                $courierIncomeAccount->save();

                $this->insertSettlementStatementLog(
                    $courierIncomeAccount->id,
                    $transactionDate,
                    $referenceNo,
                    'courier_settlement',
                    0,
                    $courierIncomeAmount,
                    'Courier income from settlement: ' . $referenceNo . ' - Order #' . $order->code,
                    $settlement
                );

                $courierIncomeData = [
                    'id' => $courierIncomeAccount->id,
                    'name' => $courierIncomeAccount->name,
                    'old_balance' => number_format($oldCourierIncomeBalance, 2),
                    'added_amount' => number_format($courierIncomeAmount, 2),
                    'new_balance' => number_format($courierIncomeAccount->current_balance, 2)
                ];
            } elseif ($courierIncomeAmount < 0) {
                $badDebtAccount = ChartOfAccount::getBadDebtExpenseAccount();
                if (!$badDebtAccount) {
                    $badDebtAccount = ChartOfAccount::create([
                        'name' => 'Bad Debt Expense',
                        'code' => '5-51001',
                        'type' => 'expense',
                        'sub_type' => 'expense',
                        'status' => 'active',
                        'is_deleted' => 0,
                        'current_balance' => 0,
                        'opening_balance' => 0
                    ]);
                }
                $oldBadDebtBalance = $badDebtAccount->current_balance;
                $lossAmount = abs($courierIncomeAmount);
                $badDebtAccount->current_balance += $lossAmount;
                $badDebtAccount->save();

                $this->insertSettlementStatementLog(
                    $badDebtAccount->id,
                    $transactionDate,
                    $referenceNo,
                    'courier_settlement',
                    $lossAmount,
                    0,
                    'Loss from courier settlement: ' . $referenceNo . ' - Order #' . $order->code . ' (Shipping: ' . number_format($totalShippingCost, 2) . ' - Fees: ' . number_format($courierFee + $settlementFee, 2) . ')',
                    $settlement
                );

                $badDebtData = [
                    'id' => $badDebtAccount->id,
                    'name' => $badDebtAccount->name,
                    'old_balance' => number_format($oldBadDebtBalance, 2),
                    'added_amount' => number_format($lossAmount, 2),
                    'new_balance' => number_format($badDebtAccount->current_balance, 2),
                    'note' => 'Loss from courier settlement (Shipping cost ' . number_format($totalShippingCost, 2) . ' - Total fees ' . number_format($courierFee + $settlementFee, 2) . ')'
                ];
            }
        }

        DB::commit();

        // Prepare response
        $responseData = [
            'success' => true,
            'message' => 'Order settled successfully',
            'settlement_no' => $settlement->settlement_no,
            'calculation' => [
                'total_amount' => number_format($totalAmount, 2),
                'total_shipping_cost' => number_format($totalShippingCost, 2),
                'total_cogs' => number_format($totalCOGS, 2),
                'courier_fee' => number_format($courierFee, 2),
                'settlement_fee' => number_format($isPartialDelivered ? 0 : $settlementFee, 2),
                'net_amount' => number_format($isPartialDelivered ? ($totalAmount - $courierFee) : $netAmount, 2),
                'courier_income_amount' => number_format($courierIncomeAmount, 2),
                'base_sales_amount' => number_format($baseSalesAmount, 2),
                'final_sales_amount' => number_format($salesAmount, 2),
                'is_paid_and_delivered' => $isPaidAndDelivered,
                'is_partial_delivered' => $isPartialDelivered,
                'partial_payment_choice' => $partialPaymentChoice
            ],
            'inventory_reduction' => $inventoryReductionDetails,
            'account_updates' => [
                'accounts_receivable' => [
                    'id' => $accountsReceivable->id ?? null,
                    'name' => ($accountsReceivable->name ?? 'N/A'),
                    'old_balance' => number_format($oldReceivableBalance ?? 0, 2),
                    'deducted_amount' => $isPosAlreadyAccounted ? 'Skipped (POS)' : number_format($totalAmount, 2),
                    'new_balance' => number_format(($accountsReceivable->current_balance ?? 0), 2)
                ],
                'selected_account' => [
                    'id' => $account->id,
                    'name' => $account->name,
                    'old_balance' => number_format($oldAccountBalance ?? 0, 2),
                    'added_amount' => $isPosAlreadyAccounted ? 'Skipped (POS)' : number_format(
                        $isPartialDelivered && $partialPaymentChoice == 'customer' 
                            ? ($courierDifference > 0 ? $profitAmount : ($courierDifference < 0 ? $totalShippingCost : 0))
                            : ($isPartialDelivered && $partialPaymentChoice == 'admin' 
                                ? -$courierFee 
                                : $netAmount), 
                        2
                    ),
                    'new_balance' => number_format($account->current_balance, 2)
                ],
                'sales_account' => [
                    'id' => $salesAccount->id ?? null,
                    'name' => ($salesAccount->name ?? 'N/A'),
                    'old_balance' => number_format($oldSalesBalance ?? 0, 2),
                    'added_amount' => $isPosAlreadyAccounted ? 'Skipped (POS)' : number_format($salesAmount, 2),
                    'new_balance' => number_format(($salesAccount->current_balance ?? 0), 2)
                ],
                'courier_fee_expense' => [
                    'id' => $courierExpenseAccount->id,
                    'name' => $courierExpenseAccount->name,
                    'old_balance' => number_format($oldCourierExpenseBalance, 2),
                    'added_amount' => number_format($courierFee, 2),
                    'new_balance' => number_format($courierExpenseAccount->current_balance, 2)
                ]
            ]
        ];

        // Add inventory data to response if available
        if ($inventoryData) {
            $responseData['account_updates']['inventory'] = $inventoryData;
        }

        // Add COGS data to response if available
        if ($cogsData) {
            $responseData['account_updates']['cost_of_goods_sold'] = $cogsData;
        }

        // Add settlement expense to response only if it was applied
        if (!$isPartialDelivered) {
            $responseData['account_updates']['courier_settlement_expense'] = [
                'id' => $settlementExpenseAccount->id,
                'name' => $settlementExpenseAccount->name,
                'old_balance' => number_format($oldSettlementExpenseBalance, 2),
                'added_amount' => number_format($settlementFee, 2),
                'new_balance' => number_format($settlementExpenseAccount->current_balance, 2)
            ];
        }

        if ($courierIncomeData) {
            $responseData['account_updates']['courier_income'] = $courierIncomeData;
        }
        if ($badDebtData) {
            $responseData['account_updates']['bad_debt_expense'] = $badDebtData;
        }

        return response()->json($responseData);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Courier settlement error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to settle order: ' . $e->getMessage()
        ]);
    }
}

/**
 * Insert statement log for settlement transactions
 */
private function insertSettlementStatementLog(
    $accountId,
    $date,
    $referenceNo,
    $type,
    $debit,
    $credit,
    $desc,
    $settlement
) {
    try {
        $account = ChartOfAccount::find($accountId);
        $balance = $account ? $account->current_balance : 0;

        return AccountStatementLog::create([
            'account_id'       => $accountId,
            'transaction_date' => $date,
            'reference_no'     => $referenceNo,
            'transaction_type' => $type,
            'debit'            => $debit,
            'credit'           => $credit,
            'balance'          => $balance,
            'description'      => $desc,
            'source_id'        => $settlement->id,
            'source_type'      => get_class($settlement),
            'voucher_id'       => null,
            'order_id'         => $settlement->order_id,
        ]);
    } catch (\Exception $e) {
        Log::error('Failed to insert settlement statement log: ' . $e->getMessage());
        throw $e;
    }
}

    // Method to get settlement report
    public function report()
    {
        $settlements = CourierSettlement::with(['order', 'user', 'account'])
            ->where('status', 'settled')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $totalSettled = CourierSettlement::where('status', 'settled')->sum('settlement_fee');
        $totalCourierFee = CourierSettlement::where('status', 'settled')->sum('courier_fee');
        $totalNetPayable = CourierSettlement::where('status', 'settled')->sum('net_payable');

        // Get expense account balances
        $courierExpense = ChartOfAccount::where('name', 'Courier Fee Expense')->first();
        $settlementExpense = ChartOfAccount::where('name', 'Courier Settlement Expense')->first();

        return view('backend.courier_settlement.report', compact(
            'settlements',
            'totalSettled',
            'totalCourierFee',
            'totalNetPayable',
            'courierExpense',
            'settlementExpense'
        ));
    }

    // Method to get settlement details
    public function getSettlementDetails($id)
    {
        $settlement = CourierSettlement::with(['settlementDetails', 'order', 'user', 'account'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $settlement
        ]);
    }
}
