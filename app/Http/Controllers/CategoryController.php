<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['name' => trim((string) $request->input('name', ''))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:categories,name'],
        ], [
            'name.required' => 'Entrez le nom de la catégorie.',
            'name.max' => 'Le nom ne peut pas dépasser 80 caractères.',
            'name.unique' => 'Cette catégorie existe déjà.',
        ]);

        $name = $data['name'];
        Category::create(['name' => $name, 'is_active' => true]);

        return redirect()->route('products.index')->with('success', "Catégorie « {$name} » ajoutée. Vous pouvez maintenant la choisir pour un article.");
    }
}
