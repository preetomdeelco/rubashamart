<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BusinessSetting;
use App\Models\ClubPoint;
use App\Models\RefundRequest;
use App\Models\OrderDetail;
use App\Models\Shop;
use App\Models\Wallet;
use App\Models\User;
use Artisan;
use Illuminate\Support\Carbon;
use Auth;
use Illuminate\Support\Facades\DB;

class RefundRequestController extends Controller
{
    public function __construct()
    {
        // Staff Permission Check
        $this->middleware(['permission:view_refund_requests'])->only('admin_index');
        $this->middleware(['permission:view_approved_refund_requests'])->only('paid_index');
        $this->middleware(['permission:view_rejected_refund_requests'])->only('rejected_index');
        $this->middleware(['permission:refund_request_configuration'])->only('refund_config');
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

    //Store Customer Refund Request
    public function request_store(Request $request, $id)
    {
        $request->validate([
            'client_bank_info' => 'required|string'
        ]);

        $order_detail = OrderDetail::where('id', $id)->first();
        $refund = new RefundRequest;
        $refund->user_id = Auth::user()->id;
        $refund->order_id = $order_detail->order_id;
        $refund->order_detail_id = $order_detail->id;
        $refund->seller_id = $order_detail->seller_id;
        $refund->seller_approval = 0;
        $refund->reason = $request->reason;
        $refund->admin_approval = 0;
        $refund->admin_seen = 0;
        $refund->refund_amount = $order_detail->price + $order_detail->tax;
        $refund->refund_status = 0;
        $refund->client_bank_info = $request->client_bank_info;

        if ($refund->save()) {
            flash(translate("Refund Request has been sent successfully"))->success();
            return redirect()->route('purchase_history.index');
        } else {
            flash(translate("Something went wrong"))->error();
            return back();
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function vendor_index()
    {
        $refunds = RefundRequest::where('seller_id', Auth::user()->id)->latest()->paginate(10);

        return view('refund_request.frontend.recieved_refund_request.index', compact('refunds'));
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function customer_index()
    {
        $refunds = RefundRequest::where('user_id', Auth::user()->id)->latest()->paginate(10);
        return view('refund_request.frontend.refund_request.index', compact('refunds'));
    }

    //Set the Refund configuration
    public function refund_config()
    {
        return view('refund_request.config');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function refund_time_update(Request $request)
    {
        $business_settings = BusinessSetting::where('type', $request->type)->first();
        if ($business_settings != null) {
            $business_settings->value = $request->value;
            $business_settings->save();
        } else {
            $business_settings = new BusinessSetting;
            $business_settings->type = $request->type;
            $business_settings->value = $request->value;
            $business_settings->save();
        }
        Artisan::call('cache:clear');
        flash(translate("Refund Request sending time has been updated successfully"))->success();
        return back();
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function refund_sticker_update(Request $request)
    {
        $business_settings = BusinessSetting::where('type', $request->type)->first();
        if ($business_settings != null) {
            $business_settings->value = $request->logo;
            $business_settings->save();
        } else {
            $business_settings = new BusinessSetting;
            $business_settings->type = $request->type;
            $business_settings->value = $request->logo;
            $business_settings->save();
        }
        Artisan::call('cache:clear');
        flash(translate("Refund Sticker has been updated successfully"))->success();
        return back();
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    // public function admin_index()
    // {
    //     $refunds = RefundRequest::where('refund_status', 0)->latest()->get();
    //     return view('refund_request.index', compact('refunds'));
    // }

    public function admin_index(Request $request)
    {
        $refunds = RefundRequest::where('refund_status', 0);

        // Check if a date range is provided
        if ($request->has('date') && !empty($request->date)) {
            // Split the date range into start and end dates
            $dateRange = explode(" to ", $request->date);
            $startDate = \Carbon\Carbon::createFromFormat('d-m-Y', trim($dateRange[0]))->startOfDay();
            $endDate = \Carbon\Carbon::createFromFormat('d-m-Y', trim($dateRange[1]))->endOfDay();

            // Apply date range filter to the query
            $refunds->whereBetween('created_at', [$startDate, $endDate]);
        }

        // Get the results
        $refunds = $refunds->latest()->get();

        return view('refund_request.index', compact('refunds'));
    }


    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function paid_index(Request $request)
    {
        $refunds_query = RefundRequest::where('refund_status', 1);

        // Date range filter based on `updated_at`
        if ($request->filled('date')) {
            $dates = explode(' to ', $request->date);
            $start_date = Carbon::createFromFormat('d-m-Y', trim($dates[0]))->startOfDay();
            $end_date = Carbon::createFromFormat('d-m-Y', trim($dates[1]))->endOfDay();

            $refunds_query = $refunds_query->whereBetween('updated_at', [$start_date, $end_date]);
        }

        $refunds = $refunds_query->latest()->get();

        return view('refund_request.paid_refund', compact('refunds'));
    }


    public function rejected_index(Request $request)
{
    $refunds_query = RefundRequest::where('refund_status', 2);

    // Apply date range filter based on `updated_at`
    if ($request->filled('date')) {
        $dates = explode(' to ', $request->date);
        $start_date = Carbon::createFromFormat('d-m-Y', trim($dates[0]))->startOfDay();
        $end_date = Carbon::createFromFormat('d-m-Y', trim($dates[1]))->endOfDay();

        $refunds_query = $refunds_query->whereBetween('updated_at', [$start_date, $end_date]);
    }

    $refunds = $refunds_query->latest()->get();

    return view('refund_request.rejected_refund', compact('refunds'));
}


    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function request_approval_vendor(Request $request)
    {
        $refund = RefundRequest::findOrFail($request->el);
        if (Auth::user()->user_type == 'admin' || Auth::user()->user_type == 'staff') {
            $refund->seller_approval = 1;
            $refund->admin_approval = 1;
        } else {
            $refund->seller_approval = 1;
        }

        if ($refund->save()) {
            return 1;
        } else {
            return 0;
        }
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    // public function refund_pay(Request $request)
    // {
    //     $refund = RefundRequest::findOrFail($request->refund_id);
    //     if ($refund->seller_approval == 1) {
    //         $seller = Shop::where('user_id', $refund->seller_id)->first();
    //         if ($seller != null) {
    //             $seller->admin_to_pay -= $refund->refund_amount;
    //         }
    //         $seller->save();
    //     }

    //     $refund_amount = $refund->refund_amount;

    //     // Club Point conversion check
    //     if (addon_is_activated('club_point')) {
    //         $club_point = ClubPoint::where('order_id', $refund->order_id)->first();
    //         if($club_point != null){
    //             $club_point_details = $club_point->club_point_details->where('product_id',$refund->orderDetail->product->id)->first();

    //             if($club_point->convert_status == 1 ){
    //                 $refund_amount -= $club_point_details->converted_amount;
    //             }
    //             else{
    //                 $club_point_details->refunded = 1;
    //                 $club_point_details->save();
    //             }
    //         }
    //     }

    //     $wallet = new Wallet;
    //     $wallet->user_id = $refund->user_id;
    //     $wallet->amount = $refund_amount;
    //     $wallet->payment_method = 'Refund';
    //     $wallet->payment_details = 'Product Money Refund';
    //     $wallet->save();
    //     $user = User::findOrFail($refund->user_id);
    //     $user->balance += $refund_amount;
    //     $user->save();
    //     if (Auth::user()->user_type == 'admin' || Auth::user()->user_type == 'staff') {
    //         $refund->admin_approval = 1;
    //         $refund->refund_status = 1;
    //     }

    //     if ($refund->save()) {
    //         flash(translate('Refund has been sent successfully.'))->success();
    //     }
    //     else {
    //         flash(translate('Something went wrong.'))->error();
    //     }
    //     return back();
    // }

    public function refund_pay(Request $request)
    {

        $refund = DB::table('refund_requests')->where('id', $request->refund_id)->first();

        // $orderCode = DB::table('orders')->where('id', $refund->order_id)->value('code');

        $refund_screenshoot = $request->payment_screenshoot;

        if (!is_file($refund_screenshoot)) {
            flash(translate('File not found.'))->error();
            return back();
        }

        // Get the file's MIME type
        $fileMimeType = $refund_screenshoot->getMimeType();

        // Check if it's an image and of allowed types (png, jpg, jpeg)
        $allowedMimeTypes = ['image/png', 'image/jpg', 'image/jpeg'];

        if (!in_array($fileMimeType, $allowedMimeTypes)) {
            flash(translate('Invalid file type. Only PNG, JPG, and JPEG are accepted.'))->error();
            return back();
        }

        // Check the file size (limit to 2MB)
        $fileSize = filesize($refund_screenshoot);
        $maxSize = 2 * 1024 * 1024; // 2MB in bytes

        if ($fileSize > $maxSize) {
            flash(translate('File size exceeds 2MB.'))->error();
            return back();
        }

        if (!$refund) {
            flash(translate('Refund request not found.'))->error();
            return back();
        }

        // Fetch order_detail_id from RefundRequest and retrieve product_id from order_details using DB::table()
        $orderDetail = DB::table('order_details')
            ->where('id', $refund->order_detail_id)
            ->select('product_id', 'quantity')
            ->first();

        if (!$orderDetail) {
            flash(translate('Order detail not found.'))->error();
            return back();
        }

        $product_id = $orderDetail->product_id;
        $quantity = $orderDetail->quantity;

        // Update product stock quantity in product_stocks table using DB::table()
        DB::table('product_stocks')
            ->where('product_id', $product_id)
            ->increment('qty', $quantity);

        DB::table('products')
            ->where('id', $product_id)
            ->decrement('num_of_sale', $quantity);

        $isCommissionRemain = DB::table('commission_histories')->where('order_id', $refund->order_id);

        if ($isCommissionRemain->exists()) {
            $isCommissionRemain->delete();
        }

        DB::statement("
            UPDATE products p
            JOIN (
                SELECT product_id, SUM(qty) AS total_qty
                FROM product_stocks
                GROUP BY product_id
            ) ps ON p.id = ps.product_id
            SET p.current_stock = ps.total_qty;
            ");

        if ($refund->seller_approval == 1) {
            $seller = DB::table('shops')
                ->where('user_id', $refund->seller_id)
                ->first();

            if ($seller) {
                DB::table('shops')
                    ->where('user_id', $refund->seller_id)
                    ->update(['admin_to_pay' => DB::raw('admin_to_pay - ' . $refund->refund_amount)]);
            }
        }

        $refund_amount = $refund->refund_amount;

        // Club Point conversion check using DB::table()
        if (addon_is_activated('club_point')) {
            $club_point = DB::table('club_points')
                ->where('order_id', $refund->order_id)
                ->first();

            if ($club_point) {
                $club_point_details = DB::table('club_point_details')
                    ->where('club_point_id', $club_point->id)
                    ->where('product_id', $product_id)
                    ->first();

                if ($club_point->convert_status == 1 && $club_point_details) {
                    $refund_amount -= $club_point_details->converted_amount;
                } elseif ($club_point_details) {
                    DB::table('club_point_details')
                        ->where('id', $club_point_details->id)
                        ->update(['refunded' => 1]);
                }
            }
        }

        // Create wallet entry using DB::table()
        DB::table('wallets')->insert([
            'user_id' => $refund->user_id,
            'amount' => $refund_amount,
            'payment_method' => 'Refund',
            'payment_details' => 'Product Money Refund',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Update user balance using DB::table()
        DB::table('users')
            ->where('id', $refund->user_id)
            ->increment('balance', $refund_amount);

        // Update refund status and admin approval using DB::table()
        if (auth()->user()->user_type == 'admin' || auth()->user()->user_type == 'staff') {

            $file = $request->file('payment_screenshoot');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->move(public_path('uploads/refund'), $fileName);
            $relativePath = 'uploads/refund/' . $fileName;
            // dd($relativePath);

            DB::table('refund_requests')
                ->where('id', $refund->id)
                ->update([
                    'admin_approval' => 1,
                    'refund_status' => 1,
                    'payment_photo' => $relativePath,
                    'note' => htmlspecialchars($request->note, ENT_QUOTES, 'UTF-8'),
                    'updated_at' => now(),
                ]);
        }

        flash(translate('Refund has been sent successfully.'))->success();

        return back();
    }


    public function reject_refund_request(Request $request)
    {
        $refund = RefundRequest::findOrFail($request->refund_id);
        if (Auth::user()->user_type == 'admin' || Auth::user()->user_type == 'staff') {
            $refund->admin_approval = 2;
            $refund->refund_status  = 2;
            $refund->reject_reason  = $request->reject_reason;
        } else {
            $refund->seller_approval = 2;
            $refund->reject_reason  = $request->reject_reason;
        }

        if ($refund->save()) {
            flash(translate('Refund request rejected successfully.'))->success();
            return back();
        } else {
            return back();
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function refund_request_send_page($id)
    {
        $order_detail = OrderDetail::findOrFail($id);
        if ($order_detail->product != null && $order_detail->product->refundable == 1) {
            return view('refund_request.frontend.refund_request.create', compact('order_detail'));
        } else {
            return back();
        }
    }

    /**
     * Show the form for view the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    //Shows the refund reason
    public function reason_view($id)
    {
        $refund = RefundRequest::findOrFail($id);
        if (Auth::user()->user_type == 'admin' || Auth::user()->user_type == 'staff') {
            if ($refund->orderDetail != null) {
                $refund->admin_seen = 1;
                $refund->save();
                return view('refund_request.reason', compact('refund'));
            }
        } else {
            return view('refund_request.frontend.refund_request.reason', compact('refund'));
        }
    }

    public function reject_reason_view($id)
    {
        $refund = RefundRequest::findOrFail($id);
        return $refund->reject_reason;
    }
}
