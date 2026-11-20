<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SiteContactController extends Controller
{
    /** Simpan kontak portal di footer; formulirnya ada di halaman Halaman Portal. */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(
            [
                'address'       => ['required', 'string', 'max:500'],
                'email'         => ['required', 'email', 'max:150'],
                'phone'         => ['nullable', 'string', 'max:50', 'regex:/^[\d\s()+.\-]+$/'],
                'service_hours' => ['nullable', 'string', 'max:150'],
            ],
            ['phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda kurung, titik, plus, atau minus.'],
            ['address' => 'alamat', 'email' => 'email', 'phone' => 'nomor telepon', 'service_hours' => 'jam layanan']
        );

        $contact = SiteContact::current();
        $contact->fill($data)->save();

        return redirect()->route('admin.site-pages.index')->with('status', 'Kontak portal disimpan.');
    }
}
