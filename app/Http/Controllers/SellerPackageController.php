<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SellerPackage;
use App\Models\SellerPackageTranslation;
use App\Models\SellerPackagePayment;
use App\Models\Shop;
use Artisan;
use Auth;
use Session;
use Carbon\Carbon;
use DB;
class SellerPackageController extends Controller
{
    public function __construct() {
        // Staff Permission Check
        $this->middleware(['permission:view_all_seller_packages'])->only('index');
        $this->middleware(['permission:add_seller_package'])->only('create');
        $this->middleware(['permission:edit_seller_package'])->only('edit');
        $this->middleware(['permission:delete_seller_package'])->only('destroy');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $seller_packages = SellerPackage::all();
        return view('seller_packages.index', compact('seller_packages'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('seller_packages.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $seller_package = new SellerPackage;
        $seller_package->name = $request->name;
        $seller_package->amount = $request->amount;
        $seller_package->product_upload_limit = $request->product_upload_limit;
        $seller_package->duration = $request->duration;
        $seller_package->logo = $request->logo;
        if ($seller_package->save()) {

            $seller_package_translation = SellerPackageTranslation::firstOrNew(['lang' => env('DEFAULT_LANGUAGE'), 'seller_package_id' => $seller_package->id]);
            $seller_package_translation->name = $request->name;
            $seller_package_translation->save();

            flash(translate('Package has been inserted successfully'))->success();
            return redirect()->route('seller_packages.index');
        } else {
            flash(translate('Something went wrong'))->error();
            return back();
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit(Request $request, $id)
    {
        $lang   = $request->lang;
        $seller_package = SellerPackage::findOrFail($id);
        return view('seller_packages.edit', compact('seller_package', 'lang'));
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
        $seller_package = SellerPackage::findOrFail($id);
        if ($request->lang == env("DEFAULT_LANGUAGE")) {
            $seller_package->name = $request->name;
        }
        $seller_package->amount = $request->amount;
        $seller_package->product_upload_limit = $request->product_upload_limit;
        $seller_package->duration = $request->duration;
        $seller_package->logo = $request->logo;
        if ($seller_package->save()) {

            $seller_package_translation = SellerPackageTranslation::firstOrNew(['lang' => $request->lang, 'seller_package_id' => $seller_package->id]);
            $seller_package_translation->name = $request->name;
            $seller_package_translation->save();
            flash(translate('Package has been inserted successfully'))->success();
            return redirect()->route('seller_packages.index');
        } else {
            flash(translate('Something went wrong'))->error();
            return back();
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $seller_package = SellerPackage::findOrFail($id);
        foreach ($seller_package->seller_package_translations as $key => $seller_package_translation) {
            $seller_package_translation->delete();
        }
        SellerPackage::destroy($id);
        flash(translate('Package has been deleted successfully'))->success();
        return redirect()->route('seller_packages.index');
    }


    //FrontEnd
    //@index
    // public function packages_payment_list()
    // {
    //     $seller_packages_payment = SellerPackagePayment::with('seller_package')->where('user_id', Auth::user()->id)->get();
    //     return view('seller_packages.frontend.packages_payment_list', compact('seller_packages_payment'));
    // }

    public function packages_payment_list(Request $request)
{
    // Start building the query
    $query = SellerPackagePayment::with('seller_package')
                ->where('user_id', Auth::user()->id);

    // Check if a date range is provided
    if ($request->has('date') && !empty($request->date)) {
        // Split the date range input into start and end dates
        [$start, $end] = explode(' to ', $request->date);

        // Convert to `Y-m-d` format for database query compatibility
        $startDate = Carbon::createFromFormat('d-m-Y', trim($start))->startOfDay();
        $endDate = Carbon::createFromFormat('d-m-Y', trim($end))->endOfDay();

        // Apply the date filter to the query
        $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    // Execute the query
    $seller_packages_payment = $query->get();

    // Pass the data to the view
    return view('seller_packages.frontend.packages_payment_list', compact('seller_packages_payment'));
}


    public function seller_packages_list()
    {
        $seller_packages = SellerPackage::all();
        return view('seller_packages.frontend.seller_packages_list', compact('seller_packages'));
    }

    public function purchase_package(Request $request)
    {
        $data['seller_package_id'] = $request->seller_package_id;
        $data['payment_method'] = $request->payment_option;

        $request->session()->put('payment_type', 'seller_package_payment');
        $request->session()->put('payment_data', $data);

        $seller_package = SellerPackage::findOrFail(Session::get('payment_data')['seller_package_id']);

        if ($seller_package->amount == 0) {
            return $this->purchase_payment_done(Session::get('payment_data'), null);
        } elseif (Auth::user()->shop->seller_package != null && $seller_package->product_upload_limit < Auth::user()->shop->seller_package->product_upload_limit) {
            flash(translate('You have more uploaded products than this package limit. You need to remove excessive products to downgrade.'))->warning();
            return back();
        }

        $decorator = __NAMESPACE__ . '\\Payment\\' . str_replace(' ', '', ucwords(str_replace('_', ' ', $request->payment_option))) . "Controller";
        if (class_exists($decorator)) {
            return (new $decorator)->pay($request);
        }
    }

    public function purchase_payment_done($payment_data, $payment)
    {
        $seller = Auth::user()->shop;
        $currentDate = now();
        $seller->seller_package_id = Session::get('payment_data')['seller_package_id'];
        $seller_package = SellerPackage::findOrFail(Session::get('payment_data')['seller_package_id']);
        $seller->product_upload_limit = $seller_package->product_upload_limit;
        // $seller->package_invalid_at = date('Y-m-d', strtotime($seller->package_invalid_at . ' +' . $seller_package->duration . 'days'));
        if($seller_package->amount > 0){
            $seller->package_invalid_at = $currentDate->addDays(31)->format('Y-m-d');
        }else{
            $seller->package_invalid_at = $currentDate->addDays(30000)->format('Y-m-d');
        }
        $seller->save();

        $seller_package = new SellerPackagePayment;
        $seller_package->user_id = Auth::user()->id;
        $seller_package->seller_package_id = Session::get('payment_data')['seller_package_id'];
        $seller_package->payment_method = Session::get('payment_data')['payment_method'];
        $seller_package->payment_details = $payment;
        $seller_package->approval = 1;
        $seller_package->offline_payment = 2;
        $seller_package->save();

        flash(translate('Package purchasing successful'))->success();
        return redirect()->route('seller.dashboard');
    }

    public function unpublish_products(Request $request)
    {
        foreach (Shop::all() as $shop) {
            if ($shop->package_invalid_at != null && Carbon::now()->diffInDays(Carbon::parse($shop->package_invalid_at), false) <= 0) {
                foreach ($shop->user->products as $product) {
                    $product->published = 0;
                    $product->save();
                }
                $shop->seller_package_id = null;
                $shop->package_invalid_at = null;
                $shop->save();
            }
        }
        Artisan::call('cache:clear');
    }

    public function purchase_package_offline(Request $request)
    {
        $seller_package = SellerPackage::findOrFail($request->package_id);

        if (Auth::user()->shop->seller_package != null && $seller_package->product_upload_limit < Auth::user()->shop->seller_package->product_upload_limit) {
            flash(translate('You have more uploaded products than this package limit. You need to remove excessive products to downgrade.'))->warning();
            return redirect()->route('seller.seller_packages_list');
        }
        $seller_package = new SellerPackagePayment;
        $seller_package->user_id = Auth::user()->id;
        $seller_package->seller_package_id = $request->package_id;
        $seller_package->payment_method = $request->payment_option;
        $seller_package->payment_details = $request->trx_id;
        $seller_package->approval = 0;
        $seller_package->offline_payment = 1;
        $seller_package->reciept = $request->photo;
        $seller_package->save();
        flash(translate('Offline payment has been done. Please wait for response.'))->success();
        return redirect()->route('seller.products');
    }


    public function packagePrice($id){
        $category = DB::table('seller_packages')->where('id', $id)->first(['name', 'amount']);
        if ($category) {
            return response()->json($category);
        } else {
            return response()->json(['error' => 'Package not found'], 404);
        }
    }

    public function seller_ofline_payment(Request $request)
    {
        // Validate the request data
        $validatedData = $request->validate([
            'transactionId' => 'required|string|max:255',
            'paymentMethod' => 'required|string|max:255',
            'Amount' => 'required|numeric',
        ]);

        try {
            // Get the current user's shop
            $shop = DB::table('shops')->where('user_id', auth()->id())->first();

            if ($shop) {
                // Get the current package details
                $currentPackage = DB::table('seller_packages')->where('id', $shop->seller_package_id)->first();

                if ($currentPackage) {
                    // Check if the new package value is greater than the current package value
                    // if ($validatedData['Amount'] > $currentPackage->amount) {
                        // Insert data into the offline_package_payment table
                        DB::table('offline_package_pamyent')->insert([
                            'transaction_id' => $validatedData['transactionId'],
                            'payment_method' => $validatedData['paymentMethod'],
                            'amount' => $validatedData['Amount'],
                            'packageName' => $request->input('packageName'),
                            'seller_package_id' => $request->input('seller_package_id'),
                            'phone' => $request->input('phone'),
                            'user_id' => auth()->id(), // Get the current logged-in user's ID
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // Return a response
                        return redirect()->back()->with('success', 'The payment was recorded successfully. Wait for the admin approval!');
                    // } else {
                    //     // Return an error response if the new package value is not greater
                    //     return redirect()->back()->with('error', 'You can only purchase a package with a higher value than your current package.');
                    // }
                } else {
                    // Return an error response if the current package is not found
                    return redirect()->back()->with('error', 'Current package not found. Please try again.');
                }
            } else {
                // Return an error response if the shop is not found
                return redirect()->back()->with('error', 'Shop not found. Please try again.');
            }
        } catch (\Exception $e) {
            // Log the error message for debugging
            \Log::error('Error recording payment: ' . $e->getMessage());

            // Return an error response with the actual error message
            return redirect()->back()->with('error', 'Failed to record payment.');
        }
    }


}
