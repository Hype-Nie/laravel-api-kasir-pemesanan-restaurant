<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AddonController extends Controller
{
    public function index()
    {
        return response()->json(Addon::all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'type' => ['nullable', Rule::in(['Toppings', 'Extra', 'Sauce'])],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $addon = Addon::create($data);

        return response()->json($addon, 201);
    }

    public function show(Addon $addon)
    {
        return response()->json($addon);
    }

    public function update(Request $request, Addon $addon)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'type' => ['sometimes', 'required', Rule::in(['Toppings', 'Extra', 'Sauce'])],
            'is_available' => ['sometimes', 'required', 'boolean'],
        ]);

        $addon->update($data);

        return response()->json($addon);
    }

    public function destroy(Addon $addon)
    {
        $addon->delete();

        return response()->json(['message' => 'Addon deleted']);
    }
}
