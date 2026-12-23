<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\MenuAddon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuAddonController extends Controller
{
    public function index()
    {
        return response()->json(MenuAddon::all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'menu_id' => ['required', 'exists:menus,id'],
            'addon_id' => [
                'required',
                'exists:addons,id',
                Rule::unique('menu_addons')->where(function ($query) use ($request) {
                    return $query->where('menu_id', $request->menu_id);
                }),
            ],
        ]);

        $menuAddon = MenuAddon::create($data);

        return response()->json($menuAddon, 201);
    }

    public function show(MenuAddon $menuAddon)
    {
        return response()->json($menuAddon);
    }

    public function update(Request $request, MenuAddon $menuAddon)
    {
        $data = $request->validate([
            'menu_id' => ['required', 'exists:menus,id'],
            'addon_id' => [
                'required',
                'exists:addons,id',
                Rule::unique('menu_addons')->where(function ($query) use ($request) {
                    return $query->where('menu_id', $request->menu_id);
                })->ignore($menuAddon->id),
            ],
        ]);

        $menuAddon->update($data);

        return response()->json($menuAddon);
    }

    public function destroy(MenuAddon $menuAddon)
    {
        $menuAddon->delete();

        return response()->json(['message' => 'Menu addon deleted']);
    }
}
