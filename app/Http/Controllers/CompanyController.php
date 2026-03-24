<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $query = Company::withTrashed()->withCount(['territories', 'contacts']);

        if ($request->has('search') && ! empty($request->search)) {
            $searchTerm = strtolower($request->search);
            $query->whereRaw('LOWER(name) LIKE ?', ['%'.$searchTerm.'%']);
        }

        $sortField = $request->input('sort', 'name');
        $sortDirection = $request->input('direction', 'asc');

        $allowedSortFields = ['name', 'territories_count', 'contacts_count'];
        if (in_array($sortField, $allowedSortFields)) {
            $query->orderBy($sortField, $sortDirection === 'desc' ? 'desc' : 'asc');
        } else {
            $query->orderBy('name', 'asc');
        }

        $perPage = $request->input('per_page', 10);
        $companies = $query->paginate($perPage)->withQueryString();

        return Inertia::render('companies/index', [
            'companies' => $companies,
            'filters' => [
                'search' => $request->search ?? '',
            ],
            'sort' => [
                'field' => $sortField,
                'direction' => $sortDirection,
            ],
        ]);
    }

    public function show(Company $company)
    {
        $company->load([
            'territories' => fn ($q) => $q->withTrashed()->with([
                'offices' => fn ($oq) => $oq->withTrashed()->withCount('contacts'),
            ]),
        ]);

        $contacts = $company->contacts()->with([
            'office' => fn ($q) => $q->withTrashed()->with(['territory' => fn ($tq) => $tq->withTrashed()]),
            'latestCategorization',
            'latestChampionAssessment',
        ])->orderBy('last_name')->get();

        return Inertia::render('companies/show', [
            'company' => $company,
            'territories' => $company->territories,
            'contacts' => $contacts,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('companies/create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        Company::create($validated);

        return redirect()->route('companies.index')->with('success', 'Company created successfully.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        $company->delete();

        return redirect()->back();
    }
}
