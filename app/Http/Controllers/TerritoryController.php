<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Territory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TerritoryController extends Controller
{
    public function create(Company $company): Response
    {
        return Inertia::render('territories/create', [
            'company' => $company,
        ]);
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'manufacturer' => 'nullable|string|max:255|sometimes',
            'website' => 'nullable|string|max:255',
        ]);

        $validated['manufacturer'] = $validated['manufacturer'] ?? '';
        $company->territories()->create($validated);

        return redirect()->route('companies.show', $company)->with('success', 'Territory created successfully.');
    }

    public function destroy(Territory $territory): RedirectResponse
    {
        $companyId = $territory->company_id;
        $territory->delete();

        return redirect()->route('companies.show', $companyId);
    }
}
