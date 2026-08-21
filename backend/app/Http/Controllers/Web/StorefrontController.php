<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StorefrontController extends Controller
{
    public function edit(Request $request)
    {
        $companyId = $request->user()?->user?->company_id;
        abort_unless($companyId, 403);

        $settings = DB::table('storefront_settings')->where('company_id', $companyId)->first();

        return Inertia::render('Storefront/Settings', [
            'settings' => $settings ?: [
                'hero_title' => 'Dulces momentos, hechos para ti',
                'hero_subtitle' => 'Elige tus favoritos y pide desde tu celular.',
                'hero_button_label' => 'Ver productos',
                'hero_image_url' => '',
                'whatsapp_number' => '',
            ],
        ]);
    }

    public function update(Request $request)
    {
        $companyId = $request->user()?->user?->company_id;
        abort_unless($companyId, 403);

        $data = $request->validate([
            'hero_title' => 'required|string|max:120',
            'hero_subtitle' => 'nullable|string|max:500',
            'hero_button_label' => 'required|string|max:40',
            'hero_image_url' => 'nullable|url|max:2048',
            'whatsapp_number' => 'nullable|string|max:30',
        ]);

        DB::table('storefront_settings')->updateOrInsert(
            ['company_id' => $companyId],
            [...$data, 'updated_at' => now(), 'created_at' => now()]
        );

        return back()->with('success', 'Portada de la tienda actualizada.');
    }
}
