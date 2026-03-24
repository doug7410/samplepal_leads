<?php

namespace App\Http\Controllers;

use App\Models\ChampionAssessment;
use App\Models\Company;
use App\Models\Contact;
use App\Models\ContactCategorization;
use App\Models\Office;
use App\Models\Territory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        $query = Contact::with([
            'office' => fn ($q) => $q->withTrashed()->with(['territory' => fn ($tq) => $tq->withTrashed()->with('company')]),
            'latestCategorization',
            'latestChampionAssessment',
        ]);

        if ($request->filled('company_id')) {
            $company = Company::find($request->company_id);
            if ($company) {
                $officeIds = Office::whereIn('territory_id', $company->territories()->pluck('id'))->pluck('id');
                $query->whereIn('office_id', $officeIds);
            }
        }

        if ($request->filled('territory_id')) {
            $officeIds = Office::where('territory_id', $request->territory_id)->pluck('id');
            $query->whereIn('office_id', $officeIds);
        }

        if ($request->filled('deal_status')) {
            $query->where('deal_status', $request->deal_status);
        }

        if ($request->filled('job_title')) {
            $query->where('job_title', $request->job_title);
        }

        if ($request->filled('job_title_category')) {
            $query->where('job_title_category', $request->job_title_category);
        }

        if ($request->filled('has_email')) {
            if ($request->has_email === 'with') {
                $query->whereNotNull('email')->where('email', '!=', '');
            } elseif ($request->has_email === 'without') {
                $query->where(function ($q) {
                    $q->whereNull('email')->orWhere('email', '');
                });
            }
        }

        $contacts = $query->get();
        $companies = Company::orderBy('name')->get(['id', 'name']);
        $territories = Territory::orderBy('name')->get(['id', 'name', 'company_id']);
        $jobTitles = Contact::whereNotNull('job_title')->where('job_title', '!=', '')->distinct()->orderBy('job_title')->pluck('job_title');
        $jobCategories = Contact::whereNotNull('job_title_category')->where('job_title_category', '!=', '')->distinct()->orderBy('job_title_category')->pluck('job_title_category');

        return Inertia::render('contacts/index', [
            'contacts' => $contacts,
            'companies' => $companies,
            'territories' => $territories,
            'jobTitles' => $jobTitles,
            'jobCategories' => $jobCategories,
            'filters' => [
                'company_id' => $request->company_id,
                'territory_id' => $request->territory_id,
                'deal_status' => $request->deal_status,
                'job_title' => $request->job_title,
                'job_title_category' => $request->job_title_category,
                'has_email' => $request->has_email,
            ],
        ]);
    }

    public function create($office_id)
    {
        $office = Office::findOrFail($office_id);

        return Inertia::render('contacts/create', [
            'office_id' => $office_id,
            'office' => $office->load('territory.company'),
            'errors' => session()->get('errors') ? session()->get('errors')->getBag('default')->getMessages() : (object) [],
        ]);
    }

    public function toggleContacted($id)
    {
        $contact = Contact::findOrFail($id);
        $contact->has_been_contacted = ! $contact->has_been_contacted;
        $contact->save();

        return redirect()->back();
    }

    public function updateCategory(Request $request, $id)
    {
        $validated = $request->validate([
            'job_title_category' => 'nullable|string|in:Principal,Sales,Operations,Quotations,Project Manager,Other',
            'reasoning' => 'nullable|string|max:1000',
        ]);

        $contact = Contact::findOrFail($id);
        $oldCategory = $contact->job_title_category;
        $newCategory = $validated['job_title_category'];

        $contact->update([
            'job_title_category' => $newCategory,
            'categorization_approved' => true,
        ]);

        if ($oldCategory !== $newCategory) {
            ContactCategorization::create([
                'contact_id' => $contact->id,
                'source' => 'human',
                'old_category' => $oldCategory,
                'new_category' => $newCategory,
                'reasoning' => $validated['reasoning'] ?? null,
            ]);
        }

        return redirect()->back();
    }

    public function toggleApproval($id)
    {
        $contact = Contact::findOrFail($id);
        $contact->update(['categorization_approved' => ! $contact->categorization_approved]);

        return redirect()->back();
    }

    public function updateCategorizationReason(Request $request, $id)
    {
        $validated = $request->validate([
            'reasoning' => 'required|string|max:1000',
        ]);

        $contact = Contact::findOrFail($id);

        ContactCategorization::create([
            'contact_id' => $contact->id,
            'source' => 'human',
            'old_category' => $contact->job_title_category,
            'new_category' => $contact->job_title_category,
            'reasoning' => $validated['reasoning'],
        ]);

        return redirect()->back();
    }

    public function updateChampionReason(Request $request, $id)
    {
        $validated = $request->validate([
            'reasoning' => 'required|string|max:1000',
        ]);

        $contact = Contact::findOrFail($id);

        ChampionAssessment::create([
            'contact_id' => $contact->id,
            'is_champion' => $contact->is_champion,
            'source' => 'human',
            'reasoning' => $validated['reasoning'],
        ]);

        return redirect()->back();
    }

    public function toggleChampion(Request $request, $id)
    {
        $validated = $request->validate([
            'reasoning' => 'nullable|string|max:1000',
        ]);

        $contact = Contact::findOrFail($id);
        $newStatus = ! $contact->is_champion;

        $contact->update(['is_champion' => $newStatus]);

        ChampionAssessment::create([
            'contact_id' => $contact->id,
            'is_champion' => $newStatus,
            'source' => 'human',
            'reasoning' => $validated['reasoning'] ?? null,
        ]);

        return redirect()->back();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'office_id' => 'required|exists:offices,id',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'has_been_contacted' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        Contact::create($validated);

        return redirect()->route('companies.index')
            ->with('success', 'Contact created successfully.');
    }

    public function edit($id)
    {
        $contact = Contact::with([
            'office' => fn ($q) => $q->withTrashed()->with(['territory' => fn ($tq) => $tq->withTrashed()->with('company')]),
            'categorizations',
        ])->findOrFail($id);
        $offices = Office::with('territory')->orderBy('name')->get(['id', 'name', 'territory_id']);

        return Inertia::render('contacts/edit', [
            'contact' => $contact,
            'offices' => $offices,
            'errors' => session()->get('errors') ? session()->get('errors')->getBag('default')->getMessages() : (object) [],
        ]);
    }

    public function update(Request $request, $id)
    {
        $contact = Contact::findOrFail($id);

        $validated = $request->validate([
            'office_id' => 'required|exists:offices,id',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'job_title_category' => 'nullable|string|in:Principal,Sales,Operations,Quotations,Project Manager,Other',
            'categorization_approved' => 'boolean',
            'has_been_contacted' => 'boolean',
            'notes' => 'nullable|string',
            'categorization_reasoning' => 'nullable|string|max:1000',
        ]);

        $oldCategory = $contact->job_title_category;
        $newCategory = $validated['job_title_category'] ?? null;
        $reasoning = $validated['categorization_reasoning'] ?? null;
        unset($validated['categorization_reasoning']);

        if ($oldCategory !== $newCategory) {
            $validated['categorization_approved'] = true;

            ContactCategorization::create([
                'contact_id' => $contact->id,
                'source' => 'human',
                'old_category' => $oldCategory,
                'new_category' => $newCategory,
                'reasoning' => $reasoning,
            ]);
        }

        $contact->update($validated);

        return redirect()->route('contacts.index')
            ->with('success', 'Contact updated successfully.');
    }

    public function destroy($id)
    {
        $contact = Contact::findOrFail($id);
        $contact->delete();

        return redirect()->route('contacts.index')
            ->with('success', 'Contact deleted successfully.');
    }
}
