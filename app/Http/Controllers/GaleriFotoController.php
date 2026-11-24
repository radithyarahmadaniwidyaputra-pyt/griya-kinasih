<?php

namespace App\Http\Controllers;

use App\Models\GaleriFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GaleriFotoController extends Controller
{
    public function index()
    {
        $photos = GaleriFoto::latest()->get();
        $published = $photos->where('status', 'published')->count();
        $draft = $photos->where('status', 'draft')->count();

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
            'photos'   => 'required|array|min:1',
            'photos.*' => 'image|mimes:jpeg,png,jpg|max:10240',
            'titles'   => 'required|array|min:1',
            'titles.*' => 'required|string|max:255',
            'desc'     => 'nullable|string|max:255',
        ]);

        $files  = $request->file('photos');
        $titles = $request->input('titles');
        $desc   = $request->input('desc', '');

        foreach ($files as $i => $file) {
            $path = $file->store('galeri', 'public');

            GaleriFoto::create([
                'title'  => $titles[$i] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'desc'   => $desc,
                'image'  => $path,
                'status' => 'draft',
            ]);
        }

        $count = count($files);
        return redirect()->route('admin.galeri')
            ->with('galeri_msg', "{$count} foto berhasil ditambahkan sebagai draf.");
    }

    public function show(GaleriFoto $foto)
    {
        return view('admin.galeri-detail', [
            'active' => 'galeri',
            'photo'  => $foto,
        ]);
    }

    public function edit(GaleriFoto $foto)
    {
        return view('admin.galeri-edit', [
            'active' => 'galeri',
            'photo'  => $foto,
        ]);
    }

    public function update(Request $request, GaleriFoto $foto)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'desc'  => 'nullable|string|max:255',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
        ]);

        if ($request->hasFile('photo')) {
            Storage::disk('public')->delete($foto->image);
            $foto->image = $request->file('photo')->store('galeri', 'public');
        }

        $foto->title = $request->input('title');
        $foto->desc  = $request->input('desc', '');

        if ($request->has('publish')) {
            $foto->status = 'published';
        }

        $foto->save();

        return redirect()->route('admin.galeri')
            ->with('galeri_msg', 'Foto berhasil diperbarui.');
    }

    public function confirmDelete(GaleriFoto $foto)
    {
        return view('admin.galeri-hapus', [
            'active' => 'galeri',
            'photo'  => $foto,
        ]);
    }

    public function destroy(GaleriFoto $foto)
    {
        Storage::disk('public')->delete($foto->image);
        $foto->delete();

        return redirect()->route('admin.galeri')
            ->with('galeri_msg', 'Foto berhasil dihapus.');
    }
}
