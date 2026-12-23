<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MenuController extends Controller
{
    public function index()
    {
        return response()->json(Menu::all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'image' => ['sometimes', 'nullable', 'mimes:png,jpeg,jpg,webp', 'max:2048'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $imagePath = $this->storeMenuImage($request);
        if ($imagePath !== null) {
            $data['image'] = $imagePath;
        }

        $menu = Menu::create($data);

        return response()->json($menu, 201);
    }

    public function show(Menu $menu)
    {
        return response()->json($menu);
    }

    public function update(Request $request, Menu $menu)
    {
        $data = $request->validate([
            'category_id' => ['sometimes', 'required', 'exists:categories,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'image' => ['sometimes', 'nullable', 'mimes:png,jpeg,jpg,webp', 'max:2048'],
            'is_available' => ['sometimes', 'required', 'boolean'],
        ]);

        $imagePath = $this->storeMenuImage($request);
        if ($imagePath !== null) {
            $data['image'] = $imagePath;
        }

        $menu->update($data);

        return response()->json($menu);
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();

        return response()->json(['message' => 'Menu deleted']);
    }

    private function storeMenuImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $file = $request->file('image');
        $extension = $file->getClientOriginalExtension();
        $filename = Str::uuid()->toString();
        if ($extension !== '') {
            $filename .= '.'.$extension;
        }

        $destination = public_path('assets/menu_images');
        if (! File::exists($destination)) {
            File::makeDirectory($destination, 0755, true);
        }

        $file->move($destination, $filename);

        return 'assets/menu_images/'.$filename;
    }
}
