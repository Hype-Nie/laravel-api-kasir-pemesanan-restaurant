<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index()
    {
        return response()->json(Order::all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:50', 'unique:orders,order_number'],
            'user_id' => ['required', 'exists:users,id'],
            'order_type' => ['sometimes', Rule::in(['dine_in', 'takeaway'])],
            'table_number' => ['nullable', 'string', 'max:50'],
            'status' => ['sometimes', Rule::in([
                'pending',
                'accepted',
                'preparing',
                'ready',
                'served',
                'completed',
                'cancelled',
            ])],
            'payment_method' => ['sometimes', Rule::in(['card', 'bank', 'cash'])],
            'delivery_method' => ['sometimes', Rule::in(['door_delivery', 'pick_up'])],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $order = Order::create($data);

        return response()->json($order, 201);
    }

    public function show(Order $order)
    {
        return response()->json($order);
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'order_number' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('orders', 'order_number')->ignore($order->id)],
            'user_id' => ['sometimes', 'required', 'exists:users,id'],
            'order_type' => ['sometimes', 'required', Rule::in(['dine_in', 'takeaway'])],
            'table_number' => ['sometimes', 'nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'required', Rule::in([
                'pending',
                'accepted',
                'preparing',
                'ready',
                'served',
                'completed',
                'cancelled',
            ])],
            'payment_method' => ['sometimes', 'required', Rule::in(['card', 'bank', 'cash'])],
            'delivery_method' => ['sometimes', 'required', Rule::in(['door_delivery', 'pick_up'])],
            'total_amount' => ['sometimes', 'required', 'numeric', 'min:0'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        $order->update($data);

        return response()->json($order);
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return response()->json(['message' => 'Order deleted']);
    }
}
