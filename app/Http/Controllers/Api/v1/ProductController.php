<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Traits\HttpResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    use HttpResponses;

    // Display ALL products publically
    public function index()
    {
        $products = Product::with('user:id,name')->latest()->get();

        return $this->success($products, 'Public products retrieved successfully.');
    }

    // Display only current logged in user's products
    public function myProducts()
    {
        $products = auth()->user()->products()->latest()->get();

        return $this->success($products, 'Your products retrieved successfully.');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'required',
            'price' => 'required|numeric',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 'Validation Error', 422);
        }

        // Handle Image Upload
        $path = $request->file('image')->store('products', 'public');

        $product = auth()->user()->products()->create([
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'image' => $path,
        ]);

        return $this->success($product, 'Product created successfully.', 201);
    }

    public function show(Product $product)
    {
        return $this->success($product, 'Product details retrieved.');
    }

    public function update(Request $request, Product $product)
    {
        if (auth()->id() !== $product->user_id) {
            return $this->error(null, 'You are not authorized to update this product', 403);
        }

        $product->update($request->only(['name', 'description', 'price']));

        if ($request->hasFile('image')) {
            Storage::disk('public')->delete($product->image);
            $product->image = $request->file('image')->store('products', 'public');
            $product->save();
        }

        return $this->success($product, 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        if (auth()->id() !== $product->user_id) {
            return $this->error(null, 'You are not authorized to delete this product', 403);
        }

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return $this->success(null, 'Product deleted successfully.');
    }
}
