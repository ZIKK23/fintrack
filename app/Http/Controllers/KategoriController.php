<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Transaction;

class KategoriController extends Controller
{
    /**
     * Display a listing of categories.
     * 
     * Accessible by: All authenticated users
     */
    public function index()
    {
        $categories = Category::withCount('transactions')
            ->orderBy('jenis', 'asc')
            ->orderBy('nama_kategori', 'asc')
            ->get();
        
        // Statistics
        $totalPemasukan = Category::where('jenis', 'Pemasukan')->count();
        $totalPengeluaran = Category::where('jenis', 'Pengeluaran')->count();
        
        return view('kategori.index', compact('categories', 'totalPemasukan', 'totalPengeluaran'));
    }

    /**
     * Show the form for creating a new category.
     * 
     * Accessible by: Admin & Bendahara only
     */
    public function create()
    {
        return view('kategori.create');
    }

    /**
     * Store a newly created category in storage.
     * 
     * Accessible by: Admin & Bendahara only
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kategori' => 'required|string|max:255|unique:categories,nama_kategori',
            'jenis' => 'required|in:Pemasukan,Pengeluaran',
            'keterangan' => 'nullable|string|max:500',
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi',
            'nama_kategori.unique' => 'Nama kategori sudah ada',
            'jenis.required' => 'Jenis kategori wajib dipilih',
            'jenis.in' => 'Jenis harus Pemasukan atau Pengeluaran',
        ]);

        Category::create($validated);

        return redirect()->route('kategori.index')
            ->with('success', "Kategori '{$validated['nama_kategori']}' berhasil ditambahkan!");
    }

    /**
     * Display the specified category.
     * 
     * Accessible by: All authenticated users
     */
    public function show(string $id)
    {
        $category = Category::with(['transactions' => function($query) {
            $query->orderBy('tanggal', 'desc')->take(10);
        }])->findOrFail($id);
        
        // Statistics untuk kategori ini
        $totalTransaksi = $category->transactions()->count();
        $totalNominal = $category->transactions()->sum('nominal');
        
        return view('kategori.show', compact('category', 'totalTransaksi', 'totalNominal'));
    }

    /**
     * Show the form for editing the specified category.
     * 
     * Accessible by: Admin & Bendahara only
     */
    public function edit(string $id)
    {
        $category = Category::findOrFail($id);
        
        return view('kategori.edit', compact('category'));
    }

    /**
     * Update the specified category in storage.
     * 
     * Accessible by: Admin & Bendahara only
     */
    public function update(Request $request, string $id)
    {
        $category = Category::findOrFail($id);
        
        $validated = $request->validate([
            'nama_kategori' => 'required|string|max:255|unique:categories,nama_kategori,' . $id,
            'jenis' => 'required|in:Pemasukan,Pengeluaran',
            'keterangan' => 'nullable|string|max:500',
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi',
            'nama_kategori.unique' => 'Nama kategori sudah ada',
            'jenis.required' => 'Jenis kategori wajib dipilih',
            'jenis.in' => 'Jenis harus Pemasukan atau Pengeluaran',
        ]);

        $category->update($validated);

        return redirect()->route('kategori.index')
            ->with('success', "Kategori '{$validated['nama_kategori']}' berhasil diperbarui!");
    }

    /**
     * Remove the specified category from storage.
     * 
     * Accessible by: Admin & Bendahara only
     */
    public function destroy(string $id)
    {
        $category = Category::findOrFail($id);
        
        // Check if category has transactions
        if ($category->transactions()->count() > 0) {
            return back()->with('error', "Kategori '{$category->nama_kategori}' tidak dapat dihapus karena masih memiliki {$category->transactions()->count()} transaksi!");
        }
        
        $namaKategori = $category->nama_kategori;
        $category->delete();

        return redirect()->route('kategori.index')
            ->with('success', "Kategori '{$namaKategori}' berhasil dihapus!");
    }
}
