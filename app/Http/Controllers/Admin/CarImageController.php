<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\CarImage;
use App\Support\CarGallery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CarImageController extends Controller
{
    public function store(Request $request, Car $car): RedirectResponse
    {
        $request->validate(
            ['photos' => ['required']] + CarGallery::rules(),
            ['photos.required' => 'Pilih foto terlebih dahulu.'] + CarGallery::messages(),
        );

        if ($car->images()->count() + count($request->file('photos')) > CarGallery::MAX_PHOTOS) {
            return back()->withErrors(['photos' => 'Satu mobil maksimal '.CarGallery::MAX_PHOTOS.' foto.']);
        }

        CarGallery::add($car, $request->file('photos'));

        return back()->with('status', 'Foto ditambahkan.');
    }

    public function primary(Car $car, CarImage $image): RedirectResponse
    {
        CarGallery::setPrimary($image);

        return back()->with('status', 'Foto utama diganti.');
    }

    public function destroy(Car $car, CarImage $image): RedirectResponse
    {
        CarGallery::delete($image);

        return back()->with('status', 'Foto dihapus.');
    }
}
