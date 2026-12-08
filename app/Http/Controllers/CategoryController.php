<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\XlsxReport;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Category::withCount('products');
        if ($request->search) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        $categories = $query->latest()->paginate(15)->withQueryString();
        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string|max:255',
        ]);

        Category::create($request->only('name', 'description'));
        return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:categories,name,' . $category->id,
            'description' => 'nullable|string|max:255',
        ]);

        $category->update($request->only('name', 'description'));
        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->with(
                'error',
                'Kategori tidak bisa dihapus karena masih ada barang terkait.'
            );
        }

        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    public function exportExcel(Request $request)
    {
        $query = Category::withCount('products');
        $filters = [];

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
            $filters[] = "Cari: \"{$request->search}\"";
        }

        $categories = $query->orderBy('name')->get();

        $rows = [];
        $totalProducts = 0;

        foreach ($categories as $i => $cat) {
            $totalProducts += (int) $cat->products_count;
            $rows[] = [
                'no'             => $i + 1,
                'name'           => $cat->name,
                'description'    => $cat->description ?? '-',
                'products_count' => (int) $cat->products_count,
                'created_at'     => $cat->created_at?->timezone('Asia/Jakarta')->format('d/m/Y') ?? '-',
            ];
        }

        return XlsxReport::make(
            'Master Data Kategori Barang',
            'Daftar Kategori dan Jumlah Produk Terkait',
            'data_kategori_' . date('Ymd_His') . '.xlsx',
            'Kategori'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Kategori', 'value' => $categories->count(), 'type' => 'number'],
                ['label' => 'Total Barang Terkait', 'value' => $totalProducts, 'type' => 'number'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'name', 'label' => 'Nama Kategori', 'type' => 'text'],
                ['key' => 'description', 'label' => 'Deskripsi', 'type' => 'text', 'wrap' => true],
                ['key' => 'products_count', 'label' => 'Jumlah Barang', 'type' => 'number', 'sum' => true],
                ['key' => 'created_at', 'label' => 'Tanggal Dibuat', 'type' => 'date'],
            ])
            ->rows($rows)
            ->download();
    }
}
