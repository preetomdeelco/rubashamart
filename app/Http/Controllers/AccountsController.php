<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Upload;
use App\Models\CommissionHistory;
use App\Models\DeliveryHistory;
use App\Models\OrderDetail;
use App\Models\User;
use Artisan;
use Cache;
use Carbon\Carbon;
use CoreComponentRepository;
use DB;

class AccountsController extends Controller
{
    public function account_dashboard(Request $request)
    {
        $startDate = null;
        $endDate = null;

        // Check if the date range is provided in the request
        if ($request->has('date')) {
            // Parse the date range
            [$start, $end] = explode(' to ', $request->date);
            $startDate = Carbon::createFromFormat('d-m-Y', $start)->startOfDay();
            $endDate = Carbon::createFromFormat('d-m-Y', $end)->endOfDay();
        } else {
            // Set default date range only today's
            $endDate = Carbon::now()->endOfDay();
            $startDate = Carbon::now()->startOfDay();
        }

        // // Query to get orders placed by admin users that are delivered
        // $adminOrdersQuery = Order::join('users', 'orders.seller_id', '=', 'users.id')
        //     ->where('users.user_type', 'admin')
        //     ->where('orders.delivery_status', 'delivered');

        // // Assuming you have already fetched the orders with your initial query
        // $inhouseTotalOrderWithoutShippingCost = $adminOrdersQuery->get();

        // $totalGrandTotalWithoutShipping = 0;

        // foreach ($inhouseTotalOrderWithoutShippingCost as $order) {
        //     // Calculate shipping cost sum for the current order
        //     $shippingCost = DB::table('order_details')
        //         ->where('order_id', $order->id)
        //         ->sum('shipping_cost');

        //     // Calculate final total for the order without shipping cost
        //     $finalTotalWithoutShipping = $order->grand_total - $shippingCost;

        //     // Add the final total without shipping cost to the accumulated total
        //     $totalGrandTotalWithoutShipping += $finalTotalWithoutShipping;
        // }

        // // Now $totalGrandTotalWithoutShipping contains the sum of all grand_totals after subtracting shipping costs
        // // You can use $totalGrandTotalWithoutShipping as needed in your application


        // // Query to get orders placed by seller users that are delivered
        // $sellerOrdersQuery = Order::join('users', 'orders.seller_id', '=', 'users.id')
        //     ->where('users.user_type', 'seller')
        //     ->where('orders.delivery_status', 'delivered');

        // // Apply date range filter if dates are provided
        // if ($startDate && $endDate) {
        //     $adminOrdersQuery->whereBetween('orders.created_at', [$startDate, $endDate]);
        //     $sellerOrdersQuery->whereBetween('orders.created_at', [$startDate, $endDate]);
        // }

        // // Get the count of admin and seller orders
        // $adminOrdersCount = $adminOrdersQuery->count();
        // $sellerOrdersCount = $sellerOrdersQuery->count();

        // // Calculate the total price of admin and seller orders
        // $totalPriceOfAdminOrders = $adminOrdersQuery->sum('orders.grand_total');
        // $totalPriceOfSellersOrders = $sellerOrdersQuery->sum('orders.grand_total');


        // Query to get the total price of admin orders
        $totalPriceOfAdminOrders = DB::table('order_details')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->join('users', 'orders.seller_id', '=', 'users.id')
            ->where('users.user_type', 'admin')
            ->where('orders.delivery_status', 'delivered')
            ->where('orders.payment_status', 'paid')
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                $query->whereBetween('orders.updated_at', [$startDate, $endDate]);
            })
            ->sum('order_details.price');

        // Query to get the total price of seller orders
        // $totalPriceOfSellersOrders = DB::table('order_details')
        //     ->join('orders', 'order_details.order_id', '=', 'orders.id')
        //     ->join('users', 'orders.seller_id', '=', 'users.id')
        //     ->where('users.user_type', 'seller')
        //     ->where('orders.delivery_status', 'delivered')
        //     ->where('orders.payment_status', 'paid')
        //     ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
        //         $query->whereBetween('orders.created_at', [$startDate, $endDate]);
        //     })
        //     ->sum('order_details.price');

        // Query to get the count of admin orders
        $adminOrdersCount = DB::table('order_details')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->join('users', 'orders.seller_id', '=', 'users.id')
            ->where('users.user_type', 'admin')
            ->where('orders.delivery_status', 'delivered')
            ->where('orders.payment_status', 'paid')
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                $query->whereBetween('orders.updated_at', [$startDate, $endDate]);
            })
            ->distinct('order_details.order_id')
            ->count('order_details.order_id');

        // Query to get the count of seller orders
        // $sellerOrdersCount = DB::table('order_details')
        //     ->join('orders', 'order_details.order_id', '=', 'orders.id')
        //     ->join('users', 'orders.seller_id', '=', 'users.id')
        //     ->where('users.user_type', 'seller')
        //     ->where('orders.delivery_status', 'delivered')
        //     ->where('orders.payment_status', 'paid')
        //     ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
        //         $query->whereBetween('orders.created_at', [$startDate, $endDate]);
        //     })
        //     ->distinct('order_details.order_id')
        //     ->count('order_details.order_id');


        // Query to get the total price of commission seller orders
        $totalPriceOfCommissionSellerOrders = DB::table('commission_histories')
            ->join('order_details', 'commission_histories.order_detail_id', '=', 'order_details.id')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->join('users', 'orders.seller_id', '=', 'users.id')
            ->where('users.user_type', 'seller')
            ->where('orders.delivery_status', 'delivered')
            ->where('orders.payment_status', 'paid')
            ->where('commission_histories.admin_commission', '>', 0)
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                $query->whereBetween('orders.updated_at', [$startDate, $endDate]);
            })
            ->sum('order_details.price');

        // Query to get the count of commission seller orders
        $commissionSellerOrdersCount = DB::table('commission_histories')
            ->join('order_details', 'commission_histories.order_detail_id', '=', 'order_details.id')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->join('users', 'orders.seller_id', '=', 'users.id')
            ->where('users.user_type', 'seller')
            ->where('orders.delivery_status', 'delivered')
            ->where('orders.payment_status', 'paid')
            ->where('commission_histories.admin_commission', '>', 0)
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                $query->whereBetween('orders.updated_at', [$startDate, $endDate]);
            })
            ->distinct('order_details.order_id')
            ->count('order_details.order_id');


        // Query to get the total price of commission seller orders
        $totalPriceOfFixedSellerOrders = DB::table('commission_histories')
            ->join('order_details', 'commission_histories.order_detail_id', '=', 'order_details.id')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->join('users', 'orders.seller_id', '=', 'users.id')
            ->where('users.user_type', 'seller')
            ->where('orders.delivery_status', 'delivered')
            ->where('orders.payment_status', 'paid')
            ->where('commission_histories.admin_commission', '=', 0)
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                $query->whereBetween('orders.updated_at', [$startDate, $endDate]);
            })
            ->sum('order_details.price');

        // Query to get the count of commission seller orders
        $fixedSellerOrdersCount = DB::table('commission_histories')
            ->join('order_details', 'commission_histories.order_detail_id', '=', 'order_details.id')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->join('users', 'orders.seller_id', '=', 'users.id')
            ->where('users.user_type', 'seller')
            ->where('orders.delivery_status', 'delivered')
            ->where('orders.payment_status', 'paid')
            ->where('commission_histories.admin_commission', '=', 0)
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                $query->whereBetween('orders.updated_at', [$startDate, $endDate]);
            })
            ->distinct('order_details.order_id')
            ->count('order_details.order_id');

        // Get the count of all brands
        $allBrandsCount = Brand::count();

        // Query to get all paid sellers
        $totalPaidSellersQuery = DB::table('shops')
            ->join('seller_packages', 'shops.seller_package_id', '=', 'seller_packages.id')
            ->where('seller_packages.amount', '>', 0)
            ->select('shops.*', 'seller_packages.amount');

        // // Apply date range filter if dates are provided
        // if ($startDate && $endDate) {
        //     $totalPaidSellersQuery->whereBetween('shops.created_at', [$startDate, $endDate]);
        // }

        // Get the count of total paid sellers
        $totalPaidSellers = $totalPaidSellersQuery->count();

        // Query to get total offline bill of sellers
        $totalOfflineBillOfSellerQuery = DB::table('offline_package_pamyent')
            ->where('is_payment_verify', '=', '1');

        // Apply date range filter if dates are provided
        if ($startDate && $endDate) {
            $totalOfflineBillOfSellerQuery->whereBetween('created_at', [$startDate, $endDate]);
        }

        // Calculate the total offline bill of sellers
        $totalOfflineBillOfSeller = $totalOfflineBillOfSellerQuery->sum('amount');

        // // Query to get all seller due amounts
        // $allSellerDueAmountsQuery = Shop::query();

        // // Apply date range filter if dates are provided
        // if ($startDate && $endDate) {
        //     $allSellerDueAmountsQuery->whereBetween('created_at', [$startDate, $endDate]);
        // }

        // Calculate the total due amounts of all sellers
        $allSellerDueAmounts = Shop::sum('admin_to_pay');

        // Query to calculate the total admin profit
        $totalAdminProfitQuery = DB::table('order_details')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->join('users', 'order_details.seller_id', '=', 'users.id')
            ->join('products', 'order_details.product_id', '=', 'products.id')
            ->where('users.user_type', '=', 'admin')
            ->where('orders.payment_status', '=', 'paid');

        // Apply date range filter if dates are provided
        if ($startDate && $endDate) {
            $totalAdminProfitQuery->whereBetween('orders.updated_at', [$startDate, $endDate]);
        }

        // Calculate the total admin profit
        // $totalAdminProfit = $totalAdminProfitQuery->sum(DB::raw('(order_details.price - products.buy_price) * order_details.quantity'));
          $totalAdminProfit = $totalAdminProfitQuery->sum(DB::raw('(order_details.price - (products.buy_price * order_details.quantity))'));

        // Query to get the total seller profit from commission
        $totalSellerProfitFromCommissionQuery = CommissionHistory::query();

        // Apply date range filter if dates are provided
        if ($startDate && $endDate) {
            $totalSellerProfitFromCommissionQuery->whereBetween('updated_at', [$startDate, $endDate]);
        }

        // Calculate the total seller profit from commission
        $totalSellerProfitFromCommission = $totalSellerProfitFromCommissionQuery->sum('admin_commission');

        // calculate expense sum
        $totalExpenseQuery = DB::table('expense');
        if ($startDate && $endDate) {
            $totalExpenseQuery->whereBetween('created_at', [$startDate, $endDate]);
        }
        $totalExpens = $totalExpenseQuery->sum('amount');

        // Total refund amount
        $totalRefundAmountQuery = DB::table('refund_requests')
            ->where('refund_status', 1);

        if ($startDate && $endDate) {
            $totalRefundAmountQuery->whereBetween('updated_at', [$startDate, $endDate]);
        }

        $totalRefundAmount = $totalRefundAmountQuery->sum('refund_amount');

        // In-House Purchase stock
        $totalPurchessValue = Product::where('added_by', 'admin')
            ->sum(DB::raw('buy_price * current_stock'));

        $totalSalesValue = Product::where('added_by', 'admin')
            ->sum(DB::raw('unit_price * current_stock'));

            $delivery_boy_commission_total = DeliveryHistory::where('delivery_status', 'delivered');
            if ($startDate && $endDate) {
                $delivery_boy_commission_total->whereBetween('updated_at', [$startDate, $endDate]);
            }
            $delivery_boy_commission_total = $delivery_boy_commission_total->sum('earning');

            $earning_from_delivery_cost_total = OrderDetail::where('delivery_status', 'delivered'); // after delivery a product will added delivery cost
            if ($startDate && $endDate) {
                $earning_from_delivery_cost_total->whereBetween('updated_at', [$startDate, $endDate]);
            }
            $earning_from_delivery_cost_total = $earning_from_delivery_cost_total->sum('shipping_cost');

            $delivery_cost_profit = $earning_from_delivery_cost_total - $delivery_boy_commission_total;

        // Pass the calculated data to the view
        return view('backend.accounts_dashboard', [
            'allAdminOrders' => $adminOrdersCount,
            'sellerOrdersCount' => $commissionSellerOrdersCount,
            'totalPriceOfAdminOrders' => $totalPriceOfAdminOrders,
            'totalPriceOfSellersOrders' => $totalPriceOfCommissionSellerOrders,
            'allBrandsCount' => $allBrandsCount,
            'totalPaidSellers' => $totalPaidSellers,
            'totalOfflineBillOfSeller' => $totalOfflineBillOfSeller,
            'allSellerDueAmounts' => $allSellerDueAmounts,
            'totalAdminProfit' => $totalAdminProfit,
            'totalSellerProfit' => $totalSellerProfitFromCommission,
            'totalExpens' => $totalExpens,
            'totalRefundAmount' => $totalRefundAmount,
            'fixedSellerOrdersCount' => $fixedSellerOrdersCount,
            'totalPriceOfFixedSellerOrders' => $totalPriceOfFixedSellerOrders,
            'totalPurchessValue' => $totalPurchessValue,
            'totalSalesValue' => $totalSalesValue,
            'delivery_boy_commission_total' => $delivery_boy_commission_total,
            'earning_from_delivery_cost_total' => $earning_from_delivery_cost_total,
            'delivery_cost_profit' => $delivery_cost_profit
        ]);
    }
}
