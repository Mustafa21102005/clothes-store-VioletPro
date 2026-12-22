<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadColorImagesRequest;
use App\Models\Image;
use App\Models\Product;
use App\Models\ProductColor;
use App\Support\ProductPhotos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ColorImageController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(UploadColorImagesRequest $request, Product $product, ProductColor $color): RedirectResponse
    {
        // If this color already has a main photo, the new ones are extras. If not, the first upload becomes the main.
        $hasPrimary = $color->images()->where('is_primary', true)->exists();

        foreach ($request->file('images') as $index => $file) {
            // store() saves the file under storage/app/public/products/{product id}/ with a random unique name, so two files called "photo.jpg" never overwrite each other. It returns the path we keep in the database.
            $path = $file->store("products/{$product->id}", 'public');

            $color->images()->create([
                'path' => $path,
                'alt' => "{$product->name} in {$color->name}", // the text for screen readers and broken images
                'is_primary' => ! $hasPrimary && $index === 0,
            ]);
        }

        $count = count($request->file('images'));

        return back()->with('success', $count === 1 ? 'Photo uploaded.' : "{$count} photos uploaded.");
    }

    public function makePrimary(Product $product, ProductColor $color, Image $image): RedirectResponse
    {
        // Exactly ONE main photo per color: turn them all off, then turn this one on, together or not at all.
        DB::transaction(function () use ($color, $image) {
            $color->images()->reorder()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return back()->with('success', 'Main photo updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product, ProductColor $color, Image $image): RedirectResponse
    {
        // A best seller must always keep at least one photo (the homepage shows it).
        // If this is the product's LAST photo, refuse. The message appears as a toast through the flash "error".
        if ($product->is_best_seller && ProductPhotos::count($product) <= 1) {
            return back()->with('error', 'This is the last photo of a best seller. Add another photo first, or remove its best seller status.');
        }

        DB::transaction(function () use ($color, $image) {
            $wasPrimary = $image->is_primary;

            Storage::disk('public')->delete($image->path);
            $image->delete();

            // The main photo was deleted: the next photo takes over, so the color always has a main one.
            if ($wasPrimary) {
                $color->images()->first()?->update(['is_primary' => true]);
            }
        });

        return back()->with('success', 'Photo deleted.');
    }
}
