<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\CartAddon;
use Illuminate\Http\Request;

class CartAddonController extends Controller
{
    public function index()
    {
        return response()->json(CartAddon::all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'cart_id' => ['required', 'exists:carts,id'],
            'addon_id' => ['required', 'exists:addons,id'],
            'addon_price' => ['required', 'numeric', 'min:0'],
        ]);

        $cartAddon = CartAddon::create($data);

        return response()->json($cartAddon, 201);
    }

    public function show(CartAddon $cartAddon)
    {
        return response()->json($cartAddon);
    }

    public function update(Request $request, CartAddon $cartAddon)
    {
        $data = $request->validate([
            'cart_id' => ['sometimes', 'required', 'exists:carts,id'],
            'addon_id' => ['sometimes', 'required', 'exists:addons,id'],
            'addon_price' => ['sometimes', 'required', 'numeric', 'min:0'],
        ]);

        $cartAddon->update($data);

        return response()->json($cartAddon);
    }

    public function destroy(CartAddon $cartAddon)
    {
        $cartAddon->delete();

        return response()->json(['message' => 'Cart addon deleted']);
    }
}
