<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Shop;
use App\Models\Product;
use App\Models\SellerPackage;
use Carbon\Carbon;

class ValidateSellerProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'validate:seller-products';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Validate seller products and unpublish excess products based on package limits';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Step 1: Get all users who are sellers
        $sellers = User::where('user_type', 'seller')->get();

        foreach ($sellers as $seller) {
            // Step 2: Get seller's shop and product upload limit
            $shop = Shop::where('user_id', $seller->id)->first();

            if (!$shop) continue; // Skip if shop does not exist

            $uploadLimit = $shop->product_upload_limit;
            $sellerPackageId = $shop->seller_package_id;

            // Step 3: Check if seller has a valid package and it's not expired
            if ($sellerPackageId && $shop->package_invalid_at) {
                $package = SellerPackage::find($sellerPackageId);

                if ($package && $package->amount > 0) {
                    // Check if the package is still valid
                    $packageInvalidAt = Carbon::parse($shop->package_invalid_at);
                    if ($packageInvalidAt->isFuture()) {
                        // Step 4: Get count of published products for this seller
                        $publishedProductsCount = Product::where('user_id', $seller->id)
                            ->where('published', 1)
                            ->count();

                        // Step 5: If published products exceed the allowed limit, unpublish the oldest products
                        if ($publishedProductsCount > $uploadLimit) {
                            // Fetch oldest products over the limit
                            $productsToUnpublish = Product::where('user_id', $seller->id)
                                ->where('published', 1)
                                ->orderBy('created_at', 'asc') // Oldest first
                                ->take($publishedProductsCount - $uploadLimit) // Get the excess products
                                ->get();

                            // Unpublish the excess products
                            foreach ($productsToUnpublish as $product) {
                                $product->published = 0; // Unpublish
                                $product->save(); // Save the changes
                            }
                        }
                    }
                }
            }
        }

        // Output a success message to the console
        $this->info('Seller product validation completed successfully.');
    }
}
