<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Upload;
use App\Models\User;
use Artisan;
use Cache;
use Carbon\Carbon;
use CoreComponentRepository;
use DB;
use Illuminate\Support\Facades\File;

class CertificationController extends Controller
{
    /**
     * Show the admin dashboard.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $images = DB::table('certifications')->get();
        return view('backend.certifications_images_upload', compact('images'));
    }

    public function uploadCertificationImage(Request $request)
    {
        $request->validate([
            'certification_image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $imageName = time().'.'.$request->certification_image->extension();
        $request->certification_image->move(public_path('certifications'), $imageName);

        DB::table('certifications')->insert([
            'filename' => $imageName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success','Image uploaded successfully');
    }

    public function delete($id)
    {
        $certification = DB::table('certifications')->where('id', $id)->first();
        if ($certification) {
            // Delete the image file
            $filename = $certification->filename;
            File::delete(public_path('certifications/' . $filename));

            // Delete the certification from the database
            DB::table('certifications')->where('id', $id)->delete();

            return redirect()->back()->with('success', 'Certification deleted successfully');
        } else {
            return redirect()->back()->with('error', 'Certification not found');
        }
    }
}
