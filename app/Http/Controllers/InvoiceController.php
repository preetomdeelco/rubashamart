<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\Customer;
use App\Models\Language;
use App\Models\Order;
use Session;
use PDF;
use Config;

class InvoiceController extends Controller
{
    //download invoice

    public function invoice_download($id)
    {

        if (Session::has('currency_code')) {
            $currency_code = Session::get('currency_code');
        } else {
            $currency_code = Currency::findOrFail(get_setting('system_default_currency'))->code;
        }
        $language_code = Session::get('locale', Config::get('app.locale'));

        if (Language::where('code', $language_code)->first()->rtl == 1) {
            $direction = 'rtl';
            $text_align = 'right';
            $not_text_align = 'left';
        } else {
            $direction = 'ltr';
            $text_align = 'left';
            $not_text_align = 'right';
        }

        if (
            $currency_code == 'BDT' ||
            $language_code == 'bd'
        ) {
            // bengali font
            $font_family = "'Hind Siliguri','freeserif'";
        } elseif (
            $currency_code == 'KHR' ||
            $language_code == 'kh'
        ) {
            // khmer font
            $font_family = "'Hanuman','sans-serif'";
        } elseif ($currency_code == 'AMD') {
            // Armenia font
            $font_family = "'arnamu','sans-serif'";
            // }elseif($currency_code == 'ILS'){
            //     // Israeli font
            //     $font_family = "'Varela Round','sans-serif'";
        } elseif (
            $currency_code == 'AED' ||
            $currency_code == 'EGP' ||
            $language_code == 'sa' ||
            $currency_code == 'IQD' ||
            $language_code == 'ir' ||
            $language_code == 'om' ||
            $currency_code == 'ROM' ||
            $currency_code == 'SDG' ||
            $currency_code == 'ILS' ||
            $language_code == 'jo'
        ) {
            // middle east/arabic/Israeli font
            $font_family = "xbriyaz";
        } elseif ($currency_code == 'THB') {
            // thai font
            $font_family = "'Kanit','sans-serif'";
        } elseif (
            $currency_code == 'CNY' ||
            $language_code == 'zh'
        ) {
            // Chinese font
            $font_family = "'sun-exta','gb'";
        } elseif (
            $currency_code == 'MMK' ||
            $language_code == 'mm'
        ) {
            // Myanmar font
            $font_family = 'tharlon';
        } elseif (
            $currency_code == 'THB' ||
            $language_code == 'th'
        ) {
            // Thai font
            $font_family = "'zawgyi-one','sans-serif'";
        } elseif (
            $currency_code == 'USD'
        ) {
            // Thai font
            $font_family = "'Roboto','sans-serif'";
        } else {
            // general for all
            $font_family = "freeserif";
        }


        $order = Order::findOrFail($id);



    // Blade type from request
    $type = request()->get('type', 'default');

    $blade_map = [
        'a4' => 'backend.invoices.invoicea4',
        'medium' => 'backend.invoices.invoicem',
        'small' => 'backend.invoices.invoices',
        'large' => 'backend.invoices.invoice',
    ];

    $blade = $blade_map[$type] ?? 'backend.invoices.invoice';

    // Optional: size for PDF
    $size = request()->get('size', '80mm 200mm');
    $sizeArray = explode(' ', $size);
    $width = 80; $height = 200;
    if(count($sizeArray) == 2){
        preg_match('/([0-9\.]+)([a-zA-Z]+)/', $sizeArray[0], $matches);
        if(isset($matches[1])) $width = floatval($matches[1]);
        preg_match('/([0-9\.]+)([a-zA-Z]+)/', $sizeArray[1], $matchesH);
        if(isset($matchesH[1])) $height = floatval($matchesH[1]);
    }

// if($type == 'medium'){

//     $width = $height;

// }

    $config = ['format' => [$width, $height],'display_mode'=> 'fullpage'];

    // PDF generate
    $pdf = PDF::loadView($blade, [
        'order' => $order,
        'font_family' => $font_family,
        'direction' => $direction,
        'text_align' => $text_align,
        'not_text_align' => $not_text_align
    ], [], $config);

    return $pdf->stream('order'.$order->code.'.pdf');
}

}

// order er upoer ei code

        // $config = ['instanceConfigurator' => function($mpdf) {
        //     $mpdf->showImageErrors = true;
        // }];
        // mpdf config will be used in 4th params of loadview

    //     $config = [];

    //     $order = Order::findOrFail($id);
    //     return view ('backend.invoices.invoice', [
    //         'order' => $order,
    //         'font_family' => $font_family,
    //         'direction' => $direction,
    //         'text_align' => $text_align,
    //         'not_text_align' => $not_text_align
    //     ]);
    //     $pdf = PDF::loadView('backend.invoices.invoice', [
    //         'order' => $order,
    //         'font_family' => $font_family,
    //         'direction' => $direction,
    //         'text_align' => $text_align,
    //         'not_text_align' => $not_text_align
    //     ], [], $config);
    //     return $pdf->stream('order-' . $order->code . '.pdf');
    // }


        // $order = Order::findOrFail($id);



        // // Get size from request, default to "80mm 200mm"
        // $size = request()->get('size', '80mm 200mm');
        // $sizeArray = explode(' ', $size);

        // if(count($sizeArray) == 2){
        //     // Extract numeric part
        //     $width = floatval(preg_replace('/[^0-9\.]/', '', $sizeArray[0]));
        //     $height = floatval(preg_replace('/[^0-9\.]/', '', $sizeArray[1]));

        //     // Optional: handle units
        //     preg_match('/[a-zA-Z]+/', $sizeArray[0], $unitMatches);
        //     $unit = strtolower($unitMatches[0] ?? 'mm');

        //     // Convert to mm if inches
        //     if($unit == 'in'){
        //         $width *= 25.4;
        //         $height *= "auto";
        //     }

        //     $config = [
        //         'format' => [$width, $height],
        //     ];
        // } else {
        //     $config = [];
        // }

        // //   return view ('backend.invoices.invoice', [
        // //     'order' => $order,
        // //     'font_family' => $font_family,
        // //     'direction' => $direction,
        // //     'text_align' => $text_align,
        // //     'not_text_align' => $not_text_align
        // // ]);
        // // PDF generate
        // $pdf = PDF::loadView('backend.invoices.invoice', [
        //     'order' => $order,
        //     'font_family' => $font_family,
        //     'direction' => $direction,
        //     'text_align' => $text_align,
        //     'not_text_align' => $not_text_align
        // ], [], $config);

        // return $pdf->stream('order-'.$order->code.'.pdf');

        //     }
