<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\OrderItemAddon;
use Illuminate\Http\Request;

class OrderItemAddonController extends Controller
{
    public function index()
    {
        return response()->json(OrderItemAddon::all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'order_item_id' => ['required', 'exists:order_items,id'],
            'addon_id' => ['required', 'exists:addons,id'],
            'addon_price' => ['required', 'numeric', 'min:0'],
        ]);

        $orderItemAddon = OrderItemAddon::create($data);

        return response()->json($orderItemAddon, 201);
    }

    public function show(OrderItemAddon $orderItemAddon)
    {
        return response()->json($orderItemAddon);
    }

    public function update(Request $request, OrderItemAddon $orderItemAddon)
    {
        $data = $request->validate([
            'order_item_id' => ['sometimes', 'required', 'exists:order_items,id'],
            'addon_id' => ['sometimes', 'required', 'exists:addons,id'],
            'addon_price' => ['sometimes', 'required', 'numeric', 'min:0'],
        ]);

        $orderItemAddon->update($data);

        return response()->json($orderItemAddon);
    }

    public function destroy(OrderItemAddon $orderItemAddon)
    {
        $orderItemAddon->delete();

        return response()->json(['message' => 'Order item addon deleted']);
    }
}
