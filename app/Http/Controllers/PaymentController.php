<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\User;
use App\Models\SellerPackagePayment;
use DB;
use Carbon\Carbon;

class PaymentController extends Controller
{
    public function __construct()
    {
        // Staff Permission Check
        $this->middleware(['permission:seller_payment_history'])->only('payment_histories');
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    // public function index()
    // {
    //     $payments = Payment::where('seller_id', Auth::user()->seller->id)->paginate(9);
    //     return view('seller.payment_history', compact('payments'));
    // }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function payment_histories(Request $request)
    {
        $payments_query = Payment::query();

        // Apply date range filter based on `created_at`
        if ($request->filled('date')) {
            $dates = explode(' to ', $request->date);
            $start_date = Carbon::createFromFormat('d-m-Y', trim($dates[0]))->startOfDay();
            $end_date = Carbon::createFromFormat('d-m-Y', trim($dates[1]))->endOfDay();

            $payments_query = $payments_query->whereBetween('created_at', [$start_date, $end_date]);
        }

        $payments = $payments_query->orderBy('created_at', 'desc')->get();
        $totalPayments = $payments_query->sum('amount'); // Calculate total within the date range

        return view('backend.sellers.payment_histories.index', compact('payments', 'totalPayments'));
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $user = User::find(decrypt($id));
        $payments = Payment::where('seller_id', $user->id)->orderBy('created_at', 'desc')->get();
        if ($payments->count() > 0) {
            return view('backend.sellers.payment', compact('payments', 'user'));
        }
        flash(translate('No payment history available for this seller'))->warning();
        return back();
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

//     public function manualPaymentsList(Request $request)
// {
//     // Fetch all offline payments
//     $allOflinePayments = DB::table('offline_package_pamyent')
//         ->join('users', 'offline_package_pamyent.user_id', '=', 'users.id')
//         ->leftJoin('seller_packages', 'offline_package_pamyent.seller_package_id', '=', 'seller_packages.id')
//         ->leftJoin('shops', 'users.id', '=', 'shops.user_id')
//         ->select(
//             'offline_package_pamyent.*',
//             'users.name as user_name',
//             'seller_packages.amount as package_amount',
//             'shops.package_invalid_at',
//             'shops.name as shop_name' // Select the shop name
//         )
//         ->orderByRaw('is_seller_approve = 0 DESC')
//         ->orderBy('offline_package_pamyent.created_at')
//         ->get();

//     // Calculate remaining time for each payment
//     foreach ($allOflinePayments as $payment) {
//         $packageInvalidAt = $payment->package_invalid_at;
//         if ($packageInvalidAt) {
//             $expiryDate = Carbon::parse($packageInvalidAt);
//             $currentDate = Carbon::now();

//             if ($expiryDate->isPast()) {
//                 $payment->remainingTime = 'Expired';
//             } else {
//                 $daysLeft = $expiryDate->diffInDays($currentDate);
//                 $payment->remainingTime = "$daysLeft days left";
//             }
//         } else {
//             $payment->remainingTime = 'No expiry date';
//         }
//     }

//     return view('backend.sellers.payment_histories.seller_manual_payment_list', compact('allOflinePayments'));
// }

public function manualPaymentsList(Request $request)
{
    $allOflinePaymentsQuery = DB::table('offline_package_pamyent')
        ->join('users', 'offline_package_pamyent.user_id', '=', 'users.id')
        ->leftJoin('seller_packages', 'offline_package_pamyent.seller_package_id', '=', 'seller_packages.id')
        ->leftJoin('shops', 'users.id', '=', 'shops.user_id')
        ->select(
            'offline_package_pamyent.*',
            'users.name as user_name',
            'seller_packages.amount as package_amount',
            'shops.package_invalid_at',
            'shops.name as shop_name'
        );

    // Apply date range filter
    if ($request->filled('date')) {
        $dates = explode(' to ', $request->date);
        $start_date = Carbon::createFromFormat('d-m-Y', trim($dates[0]))->startOfDay();
        $end_date = Carbon::createFromFormat('d-m-Y', trim($dates[1]))->endOfDay();
        $allOflinePaymentsQuery = $allOflinePaymentsQuery->whereBetween('offline_package_pamyent.created_at', [$start_date, $end_date]);
    }

    $allOflinePayments = $allOflinePaymentsQuery
        ->orderBy('offline_package_pamyent.created_at')
        ->get()
        ->groupBy('user_id');

    // Calculate remaining time for each payment
    $allOflinePayments = $allOflinePayments->map(function ($payments) {
        $payments = $payments->sortByDesc('created_at');
        $latestPayment = $payments->first();

        foreach ($payments as $payment) {
            $packageInvalidAt = $payment->package_invalid_at;

            if ($payment->id === $latestPayment->id) {
                if ($packageInvalidAt) {
                    $expiryDate = Carbon::parse($packageInvalidAt);
                    $currentDate = Carbon::now();
                    $daysLeft = $currentDate->diffInDays($expiryDate);

                    if ($expiryDate->isPast()) {
                        $payment->remainingTime = 'Expired';
                    } elseif ($daysLeft === 30) {
                        $payment->remainingTime = '30 days left';
                    } elseif ($daysLeft > 30) {
                        $payment->remainingTime = "$daysLeft days left";
                    } else {
                        $payment->remainingTime = "$daysLeft days left";
                    }
                } else {
                    $payment->remainingTime = 'No expiry date';
                }
            } else {
                $payment->remainingTime = 'Expired';
            }
        }

        return $payments;
    })->flatten();

    return view('backend.sellers.payment_histories.seller_manual_payment_list', compact('allOflinePayments'));
}



    // public function approvePayments(Request $request)
    // {
    //     // Get the user ID from the request
    //     $userId = $request->input('user_id');

    //     // Retrieve the latest offline package info for the given user ID
    //     $offLinePackageInfoOfGivenUser = DB::table('offline_package_pamyent')
    //         ->where('user_id', $userId)
    //         ->latest()
    //         ->first();

    //     // Check if offline package info is found
    //     if ($offLinePackageInfoOfGivenUser != null) {
    //         // Extract the selected package ID from the offline package info
    //         $selectedPackageId = $offLinePackageInfoOfGivenUser->seller_package_id;

    //         // Retrieve the selected package info
    //         $selectedPackage = DB::table('seller_packages')->where('id', $selectedPackageId)->first();

    //         // Check if the selected package info is found
    //         if ($selectedPackage != null) {
    //             // Calculate the package invalid date
    //             $packageInvalidAt = now()->addDays($selectedPackage->duration)->format('Y-m-d');

    //             // Retrieve shop info for the given user ID
    //             $shopInfoOfUser = DB::table('shops')->where('user_id', $userId)->first();

    //             // Check if shop info is found
    //             if ($shopInfoOfUser != null) {
    //                 // Update the seller package ID and invalid date in the shops table
    //                 DB::table('shops')
    //                     ->where('user_id', $userId)
    //                     ->update([
    //                         'seller_package_id' => $selectedPackageId,
    //                         'package_invalid_at' => $packageInvalidAt,
    //                         'product_upload_limit' => $selectedPackage->product_upload_limit
    //                     ]);

    //                 // Mark the offline package as seller-approved
    //                 DB::table('offline_package_pamyent')
    //                     ->where('id', $offLinePackageInfoOfGivenUser->id)
    //                     ->update([
    //                         'is_seller_approve' => "1",
    //                         'is_payment_verify' => "1"
    //                     ]);

    //                 // Return JSON response with success message
    //                 return response()->json('Success: Package update successfully done!', 201);
    //             } else {
    //                 // Return error response if shop info is not found
    //                 return response()->json('Failed: Shop info not found', 404);
    //             }
    //         } else {
    //             // Return error response if selected package info is not found
    //             return response()->json('Failed: Selected package info not found', 404);
    //         }
    //     } else {
    //         // Return error response if offline package info is not found
    //         return response()->json('Failed: Offline package info not found', 404);
    //     }
    // }

    public function approvePayments(Request $request)
{
    // Get the user ID from the request
    $userId = $request->input('user_id');

    // Retrieve the latest offline package info for the given user ID
    $offLinePackageInfoOfGivenUser = DB::table('offline_package_pamyent')
        ->where('user_id', $userId)
        ->latest()
        ->first();

    // Check if offline package info is found
    if ($offLinePackageInfoOfGivenUser != null) {
        // Extract the selected package ID from the offline package info
        $selectedPackageId = $offLinePackageInfoOfGivenUser->seller_package_id;

        // Retrieve the selected package info
        $selectedPackage = DB::table('seller_packages')->where('id', $selectedPackageId)->first();

        // Check if the selected package info is found
        if ($selectedPackage != null) {
            // Retrieve shop info for the given user ID
            $shopInfoOfUser = DB::table('shops')->where('user_id', $userId)->first();

            // Check if shop info is found
            if ($shopInfoOfUser != null) {
                // Calculate the remaining days of the current package
                $currentDate = now();
                $packageInvalidAt = Carbon::parse($shopInfoOfUser->package_invalid_at);
                $remainingDays = $currentDate->diffInDays($packageInvalidAt, false);

                // Calculate the new package invalid date
                // $newPackageInvalidAt = $currentDate->addDays($selectedPackage->duration + max(0, $remainingDays))->format('Y-m-d');
                $newPackageInvalidAt = $currentDate->addDays(31)->format('Y-m-d');

                // Update the seller package ID and invalid date in the shops table
                DB::table('shops')
                    ->where('user_id', $userId)
                    ->update([
                        'seller_package_id' => $selectedPackageId,
                        'package_invalid_at' => $newPackageInvalidAt,
                        'product_upload_limit' => $selectedPackage->product_upload_limit
                    ]);

                    $seller_packages_payment = new SellerPackagePayment();
                    $seller_packages_payment->offline_payment = 1;
                    $seller_packages_payment->approval = 1;
                    $seller_packages_payment->seller_package_id = $selectedPackageId;
                    $seller_packages_payment->user_id = $userId;
                    $seller_packages_payment->payment_method = $offLinePackageInfoOfGivenUser->payment_method;
                    $seller_packages_payment->save();

                // Mark the offline package as seller-approved
                DB::table('offline_package_pamyent')
                    ->where('id', $offLinePackageInfoOfGivenUser->id)
                    ->update([
                        'is_seller_approve' => "1",
                        'is_payment_verify' => "1"
                    ]);

                // Return JSON response with success message
                return response()->json('Success: Package update successfully done!', 201);
            } else {
                // Return error response if shop info is not found
                return response()->json('Failed: Shop info not found', 404);
            }
        } else {
            // Return error response if selected package info is not found
            return response()->json('Failed: Selected package info not found', 404);
        }
    } else {
        // Return error response if offline package info is not found
        return response()->json('Failed: Offline package info not found', 404);
    }
}

}
