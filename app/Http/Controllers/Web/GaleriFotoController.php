<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GaleriFotoController extends Controller
{
    public function index()
    {
        $photos = Gallery::orderBy('order', 'asc')->latest()->get();
        $published = $photos->where('is_active', true)->count();
        $draft = $photos->where('is_active', false)->count();

        return view('admin.galeri', [
            'active' => 'galeri',
            'photos' => $photos,
            'published' => $published,
            'draft' => $draft,
        ]);
    }

    public function create()
    {
        return view('admin.galeri-tambah', ['active' => 'galeri']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'photos'    => 'required|array|min:1',
            'photos.*'  => 'image|mimes:jpeg,png,jpg,webp|max:5120',
            'titles'    => 'required|array|min:1',
            'titles.*'  => 'required|string|max:255',
            'caption'   => 'nullable|string|max:1000',
            'desc'      => 'nullable|string|max:1000',
            'order'     => 'nullable|integer|min:0',
            'is_active' => 'nullable',
        ]);

        $files   = $request->file('photos');
        $titles  = $request->input('titles');
        $caption = $request->input('caption', $request->input('desc', ''));
        $baseOrder = (int) $request->input('order', 0);
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        foreach ($files as $i => $file) {
            $path = $file->store('galleries', 'public');

            Gallery::create([
                'title'      => $titles[$i] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'caption'    => $caption,
                'image_path' => $path,
                'order'      => $baseOrder + $i,
                'is_active'  => $isActive,
            ]);
        }

        $count = count($files);
        $statusWord = $isActive ? 'dan dipublikasikan ke Beranda' : 'sebagai draf';
        return redirect()->route('admin.galeri')
            ->with('galeri_msg', "{$count} foto berhasil ditambahkan {$statusWord}.");
    }

    public function show(Gallery $foto)
    {
        return view('admin.galeri-detail', [
            'active' => 'galeri',
            'photo'  => $foto,
        ]);
    }

    public function edit(Gallery $foto)
    {
        return view('admin.galeri-edit', [
            'active' => 'galeri',
            'photo'  => $foto,
        ]);
    }

    public function update(Request $request, Gallery $foto)
    {
        $request->validate([
            'title'   => 'required|string|max:255',
            'caption' => 'nullable|string|max:1000',
            'desc'    => 'nullable|string|max:1000',
            'order'   => 'nullable|integer|min:0',
            'photo'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        if ($request->hasFile('photo')) {
            if ($foto->image_path && Storage::disk('public')->exists($foto->image_path)) {
                Storage::disk('public')->delete($foto->image_path);
            }
            $foto->image_path = $request->file('photo')->store('galleries', 'public');
        }

        $foto->title   = $request->input('title');
        $foto->caption = $request->input('caption', $request->input('desc', ''));
        if ($request->has('order')) {
            $foto->order = (int) $request->input('order', 0);
        }

        if ($request->has('publish')) {
            $foto->is_active = $request->input('publish') === '0' ? false : true;
        }

        $foto->save();

        return redirect()->route('admin.galeri')
            ->with('galeri_msg', 'Foto berhasil diperbarui.');
    }

    public function confirmDelete(Gallery $foto)
    {
        return view('admin.galeri-hapus', [
            'active' => 'galeri',
            'photo'  => $foto,
        ]);
    }

    public function destroy(Gallery $foto)
    {
        if ($foto->image_path && Storage::disk('public')->exists($foto->image_path)) {
            Storage::disk('public')->delete($foto->image_path);
        }

        $foto->delete();

        return redirect()->route('admin.galeri')
            ->with('galeri_msg', 'Foto berhasil dihapus.');
    }
}
