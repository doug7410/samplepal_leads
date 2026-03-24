<?php

namespace App\Http\Controllers;

use App\Models\Office;
use App\Models\Territory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OfficeController extends Controller
{
    public function create(Territory $territory): Response
    {
        return Inertia::render('offices/create', [
            'territory' => $territory->load('company'),
        ]);
    }

    public function store(Request $request, Territory $territory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address_line_1' => 'nullable|string|max:255',
            'address_line_2' => 'nullable|string|max:255',
            'city_or_region' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:100',
            'zip_code' => 'nullable|string|max:20',
        ]);

        $territory->offices()->create($validated);

        return redirect()->route('companies.show', $territory->company_id)->with('success', 'Office created successfully.');
    }

    public function destroy(Office $office): RedirectResponse
    {
        $companyId = $office->territory->company_id;
        $office->delete();

        return redirect()->route('companies.show', $companyId);
    }
}
