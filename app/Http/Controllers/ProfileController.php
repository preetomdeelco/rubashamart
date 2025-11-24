<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Shop;
use Hash;

class ProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('backend.admin_profile.index');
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
        //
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
    if (env('DEMO_MODE') == 'On') {
        flash(translate('Sorry! the action is not permitted in demo '))->error();
        return back();
    }

    $user = User::findOrFail($id);

    // Check if the name or phone has changed
    $nameChanged = $user->name != $request->name;
    $phoneChanged = $user->phone != $request->phone;

    $user->name = $request->name;
    $user->email = $request->email;
    $user->phone = $request->phone; // Assuming you have a phone field in your user model

    if ($request->new_password != null && ($request->new_password == $request->confirm_password)) {
        $user->password = Hash::make($request->new_password);
    }

    $user->avatar_original = $request->avatar;

    if ($user->save()) {
        // If the name or phone has changed, update the verification_status in the shops table
        if ($nameChanged || $phoneChanged) {
            $shop = Shop::where('user_id', $user->id)->first();
            if ($shop) {
                $shop->verification_status = 0;
                $shop->isEdit = 1;
                $shop->save();
            }
        }

        flash(translate('Your Profile has been updated successfully, contact with admin to farther aproval!'))->success();
        return back();
    }

    flash(translate('Sorry! Something went wrong.'))->error();
    return back();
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
}
