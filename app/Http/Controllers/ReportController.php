<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\CommissionHistory;
use App\Models\Order;
use App\Models\Wallet;
use App\Models\User;
use App\Models\Search;
use App\Models\Shop;
use Auth;
use DB;
use Carbon\Carbon;
use DataTables;
use Spatie\Activitylog\Models\Activity;

class ReportController extends Controller
{
    public function __construct()
    {
        // Staff Permission Check
        $this->middleware(['permission:in_house_product_sale_report'])->only('in_house_sale_report');
        $this->middleware(['permission:seller_products_sale_report'])->only('seller_sale_report');
        $this->middleware(['permission:products_stock_report'])->only('stock_report');
        $this->middleware(['permission:product_wishlist_report'])->only('wish_report');
        $this->middleware(['permission:user_search_report'])->only('user_search_report');
        $this->middleware(['permission:commission_history_report'])->only('commission_history');
        $this->middleware(['permission:wallet_transaction_report'])->only('wallet_transaction_history');
    }

    // public function stock_report(Request $request)
    // {
    //     $sort_by = null;
    //     $products = Product::orderBy('created_at', 'desc');
    //     if ($request->has('category_id')) {
    //         $sort_by = $request->category_id;
    //         $products = $products->where('category_id', $sort_by);
    //     }
    //     // $products = $products->paginate(15);
    //     $products = $products->get();
    //     return view('backend.reports.stock_report', compact('products', 'sort_by'));
    // }

    // public function stock_report(Request $request)
    // {
    //     $category_id = $request->input('category_id');
    //     $seller_type = $request->input('seller_type');

    //     $products = Product::with(['category', 'user', 'brand', 'shop', 'stocks'])->orderBy('created_at', 'desc');

    //     if (!empty($category_id)) {
    //         $products->where('category_id', $category_id);
    //     }

    //     if (!empty($seller_type)) {
    //         $products->whereHas('user', function ($query) use ($seller_type) {
    //             $query->where('user_type', $seller_type);
    //         });
    //     }

    //     $products = $products->get();

    //     return view('backend.reports.stock_report', compact('products', 'category_id', 'seller_type'));
    // }

    public function stock_report(Request $request)
    {
        $category_id = $request->input('category_id');
        $seller_type = $request->input('seller_type');
        $date_range = $request->input('date');

        // Initialize the query with default ordering
        $products = Product::with(['category', 'user', 'brand', 'shop', 'stocks'])->orderBy('updated_at', 'desc');

        // Apply category filtering
        if (!empty($category_id)) {
            $products->where('category_id', $category_id);
        }

        // Apply seller type filtering
        if (!empty($seller_type)) {
            $products->whereHas('user', function ($query) use ($seller_type) {
                $query->where('user_type', $seller_type);
            });
        }

        // Apply date range filtering
        if (!empty($date_range)) {
            // Split the date range into start and end dates
            [$start_date, $end_date] = explode(' to ', $date_range);
            $start_date = Carbon::createFromFormat('d-m-Y', trim($start_date))->startOfDay();
            $end_date = Carbon::createFromFormat('d-m-Y', trim($end_date))->endOfDay();

            // Filter the products by the created_at column
            $products->whereBetween('updated_at', [$start_date, $end_date]);
        }

        // Retrieve the filtered products
        $products = $products->get();

        return view('backend.reports.stock_report', compact('products', 'category_id', 'seller_type', 'date_range'));
    }

    public function in_house_sale_report(Request $request)
{
    $query = DB::table('order_details')
        ->join('products', 'products.id', '=', 'order_details.product_id')
        ->join('users', 'users.id', '=', 'order_details.seller_id')
        ->where('users.user_type', '=', 'admin')
        ->where('order_details.payment_status', '=', 'paid')
        ->where('order_details.delivery_status', '=', 'delivered')
        ->select(
            'products.name as product_name',
            'products.unit_price',
            'products.buy_price',
            'order_details.price as order_price',
            'order_details.quantity as order_quantity',
            'order_details.updated_at as order_time'
        );

    if ($request->has('date') && $request->date != '') {
        $dates = explode(' to ', $request->date);
        $startDate = Carbon::createFromFormat('d-m-Y', $dates[0])->startOfDay();
        $endDate = Carbon::createFromFormat('d-m-Y', $dates[1])->endOfDay();

        $query->whereBetween('order_details.updated_at', [$startDate, $endDate]);
    }

    $all_inhouse_sell = $query->orderBy('order_details.id', 'desc')->get();

    return view('backend.reports.in_house_sale_report', compact('all_inhouse_sell'));
}

    public function seller_sale_report(Request $request)
    {
        $query = DB::table('order_details')
        ->join('products', 'products.id', '=', 'order_details.product_id')
        ->join('users', 'users.id', '=', 'order_details.seller_id')
        ->where('users.user_type', '!=', 'admin')
        ->where('order_details.payment_status', '=', 'paid')
        ->where('order_details.delivery_status', '=', 'delivered')
        ->select(
            'products.name as product_name',
            'products.unit_price',
            'products.buy_price',
            'order_details.price as order_price',
            'order_details.quantity as order_quantity',
            'order_details.seller_id as seller_id',
            'order_details.updated_at as order_time'
        );

    if ($request->has('date') && $request->date != '') {
        $dates = explode(' to ', $request->date);
        $startDate = Carbon::createFromFormat('d-m-Y', $dates[0])->startOfDay();
        $endDate = Carbon::createFromFormat('d-m-Y', $dates[1])->endOfDay();

        $query->whereBetween('order_details.updated_at', [$startDate, $endDate]);
    }

    $all_seller_sell = $query->get();
        return view('backend.reports.seller_sale_report', compact('all_seller_sell'));
    }

    public function wish_report(Request $request)
    {
        $sort_by = null;
        $products = Product::orderBy('created_at', 'desc');
        if ($request->has('category_id')) {
            $sort_by = $request->category_id;
            $products = $products->where('category_id', $sort_by);
        }
        $products = $products->paginate(10);
        return view('backend.reports.wish_report', compact('products', 'sort_by'));
    }

    public function user_search_report(Request $request)
    {
        $searches = Search::orderBy('count', 'desc')->paginate(10);
        return view('backend.reports.user_search_report', compact('searches'));
    }

    public function commission_history(Request $request)
    {
        $seller_id = null;
        $date_range = null;

        if (Auth::user()->user_type == 'seller') {
            $seller_id = Auth::user()->id;
        }
        if ($request->seller_id) {
            $seller_id = $request->seller_id;
        }

        $commission_history = CommissionHistory::orderBy('created_at', 'desc');

        if ($request->date_range) {
            $date_range = $request->date_range;
            $date_range1 = explode(" / ", $request->date_range);
            $commission_history = $commission_history->where('created_at', '>=', $date_range1[0]);
            $commission_history = $commission_history->where('created_at', '<=', $date_range1[1]);
        }
        if ($seller_id) {

            $commission_history = $commission_history->where('seller_id', '=', $seller_id);
        }

        $commission_history = $commission_history->get();
        if (Auth::user()->user_type == 'seller') {
            return view('seller.reports.commission_history_report', compact('commission_history', 'seller_id', 'date_range'));
        }
        return view('backend.reports.commission_history_report', compact('commission_history', 'seller_id', 'date_range'));
    }

    public function wallet_transaction_history(Request $request)
    {
        $user_id = null;
        $date_range = null;

        if ($request->user_id) {
            $user_id = $request->user_id;
        }

        $users_with_wallet = User::whereIn('id', function ($query) {
            $query->select('user_id')->from(with(new Wallet)->getTable());
        })->get();

        $wallet_history = Wallet::orderBy('created_at', 'desc');

        if ($request->date_range) {
            $date_range = $request->date_range;
            $date_range1 = explode(" / ", $request->date_range);
            $wallet_history = $wallet_history->where('created_at', '>=', $date_range1[0]);
            $wallet_history = $wallet_history->where('created_at', '<=', $date_range1[1]);
        }
        if ($user_id) {
            $wallet_history = $wallet_history->where('user_id', '=', $user_id);
        }

        $wallets = $wallet_history->paginate(10);

        return view('backend.reports.wallet_history_report', compact('wallets', 'users_with_wallet', 'user_id', 'date_range'));
    }

    // ===========Custom Report Start here=============
    // public function refund_product_history(Request $request)
    // {
    //     // Fetch refund products with necessary joins and aggregations
    //     $refundProducts = DB::table('refund_requests')
    //         ->join('order_details', 'refund_requests.order_id', '=', 'order_details.order_id')
    //         ->join('users as buyers', 'refund_requests.user_id', '=', 'buyers.id')
    //         ->join('products', 'order_details.product_id', '=', 'products.id')
    //         ->select(
    //             'refund_requests.order_id',
    //             'buyers.id as user_id',
    //             'buyers.name as user_name',
    //             'buyers.phone as user_phone',
    //             'products.name as product_name',
    //             'order_details.price',
    //             'order_details.shipping_cost',
    //             DB::raw('MAX(refund_requests.refund_amount) as refund_amount'),
    //             'order_details.quantity',
    //             'order_details.payment_status',
    //             'order_details.delivery_status'
    //         )
    //         ->where('refund_requests.refund_status', 1)
    //         ->groupBy(
    //             'refund_requests.order_id',
    //             'buyers.id',
    //             'buyers.name',
    //             'buyers.phone',
    //             'products.name',
    //             'order_details.price',
    //             'order_details.shipping_cost',
    //             'order_details.quantity',
    //             'order_details.payment_status',
    //             'order_details.delivery_status'
    //         )
    //         ->get();

    //     // Fetch shop names for each refund user_id
    //     $shopNames = [];
    //     foreach ($refundProducts as $refund) {
    //         $shopName = Shop::where('user_id', $refund->user_id)->value('name');
    //         $shopNames[$refund->user_id] = $shopName ?? "Rubasha Mart"; // Default value if shop name not found
    //     }

    //     return view('backend.reports.refund_product_list', compact('refundProducts', 'shopNames'));
    // }

    public function refund_product_history(Request $request)
    {
        // Retrieve the date range from the request
        $dateRange = $request->input('date');

        // Initialize start and end dates
        $startDate = null;
        $endDate = null;

        // Check if the date range is provided and correctly split
        if ($dateRange) {
            $dates = explode(' to ', $dateRange);

            if (isset($dates[0]) && isset($dates[1])) {
                try {
                    // Parse the dates using Carbon
                    $startDate = \Carbon\Carbon::createFromFormat('d-m-Y', trim($dates[0]))->startOfDay();
                    $endDate = \Carbon\Carbon::createFromFormat('d-m-Y', trim($dates[1]))->endOfDay();
                } catch (\Exception $e) {
                    // Handle parsing errors if the date format is incorrect
                    return back()->withErrors(['date' => 'Invalid date format. Please use "dd-mm-yyyy to dd-mm-yyyy".']);
                }
            }
        }

        // Fetch refund products with necessary joins and aggregations
        $refundProducts = DB::table('refund_requests')
            ->join('order_details', 'refund_requests.order_id', '=', 'order_details.order_id')
            ->join('users as buyers', 'refund_requests.user_id', '=', 'buyers.id')
            ->join('products', 'order_details.product_id', '=', 'products.id')
            ->select(
                'refund_requests.order_id',
                'buyers.id as user_id',
                'buyers.name as user_name',
                'buyers.phone as user_phone',
                'products.name as product_name',
                'order_details.price',
                'order_details.shipping_cost',
                DB::raw('MAX(refund_requests.refund_amount) as refund_amount'),
                'order_details.quantity',
                'order_details.payment_status',
                'order_details.delivery_status'
            )
            ->where('refund_requests.refund_status', 1)
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                return $query->whereBetween('refund_requests.created_at', [$startDate, $endDate]);
            })
            ->groupBy(
                'refund_requests.order_id',
                'buyers.id',
                'buyers.name',
                'buyers.phone',
                'products.name',
                'order_details.price',
                'order_details.shipping_cost',
                'order_details.quantity',
                'order_details.payment_status',
                'order_details.delivery_status'
            )
            ->get();

        // Fetch shop names for each refund user_id
        $shopNames = [];
        foreach ($refundProducts as $refund) {
            $shopName = Shop::where('user_id', $refund->user_id)->value('name');
            $shopNames[$refund->user_id] = $shopName ?? "Rubasha Mart"; // Default value if shop name not found
        }

        return view('backend.reports.refund_product_list', compact('refundProducts', 'shopNames'));
    }



    public function seller_due_payments_history(Request $request)
    {
        $allSellersDue = Shop::where('admin_to_pay', '>', 0)->get();
        return view('backend.reports.seller_due_payment_list', compact('allSellersDue'));
    }

    public function activityLogsReport()
    {
        $activities = Activity::orderBy('created_at', 'desc')->get();
        return view('backend.reports.activity_logs', compact('activities'));
    }


    public function in_house_profit_report(Request $request)
    {
        // Start building the query
        $query = DB::table('order_details')
            ->join('products', 'products.id', '=', 'order_details.product_id')
            ->join('users', 'users.id', '=', 'order_details.seller_id')
            ->where('users.user_type', '=', 'admin')
            ->where('order_details.payment_status', '=', 'paid')
            ->where('order_details.delivery_status', '=', 'delivered')
            ->select(
                'products.name as product_name',
                'products.unit_price',
                'products.buy_price',
                'order_details.price as order_price',
                'order_details.quantity as order_quantity',
                'order_details.updated_at as order_time'
            );

        // Check if a date range is provided in the request
        if ($request->has('date') && $request->date != '') {
            $dates = explode(' to ', $request->date);
            $startDate = Carbon::createFromFormat('d-m-Y', $dates[0])->startOfDay();
            $endDate = Carbon::createFromFormat('d-m-Y', $dates[1])->endOfDay();

            // Apply date filter to the query
            $query->whereBetween('order_details.updated_at', [$startDate, $endDate]);
        }

        // Execute the query and get the results
        $all_inhouse_profit = $query->get();

        return view('backend.reports.in_house_profit_report', compact('all_inhouse_profit'));
    }

    public function delivery_detail_report(Request $request)
{
    // Start building the query
    $query = Order::with('orderDetails')
        ->where('delivery_status', 'delivered')
        ->where('payment_status', 'paid')
        ->orderBy('id', 'desc');

    // Check if a date range is provided in the request
    if ($request->has('date') && $request->date != '') {
        $dates = explode(' to ', $request->date);
        $startDate = Carbon::createFromFormat('d-m-Y', $dates[0])->startOfDay();
        $endDate = Carbon::createFromFormat('d-m-Y', $dates[1])->endOfDay();

        // Apply date filter to the query based on `updated_at`
        $query->whereBetween('updated_at', [$startDate, $endDate]);
    }

    // Execute the query and get the results
    $orders = $query->get();

    return view('backend.reports.delivery_cost_report', compact('orders'));
}
}
