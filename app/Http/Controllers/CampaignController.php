<?php

namespace App\Http\Controllers;

use App\Imports\CampaignLocationsImport;
use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class CampaignController extends Controller
{
    public function index(Request $request): View
    {
        $campaigns = Campaign::query()
            ->withCount('locations')
            ->when(
                $request->filled('q'),
                function ($query) use ($request) {
                    $q = '%'.$request->input('q').'%';
                    $query->where(function ($inner) use ($q) {
                        $inner->where('name', 'like', $q)
                            ->orWhere('description', 'like', $q);
                    });
                }
            )
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->input('status'))
            )
            ->when(
                $request->filled('start_date'),
                fn ($query) => $query->whereDate('start_date', '>=', $request->input('start_date'))
            )
            ->when(
                $request->filled('end_date'),
                fn ($query) => $query->whereDate('end_date', '<=', $request->input('end_date'))
            )
            ->latest()
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        return view('campaigns.index', [
            'campaigns' => $campaigns,
            'hasFilters' => $request->filled('q')
                || $request->filled('status')
                || $request->filled('start_date')
                || $request->filled('end_date'),
        ]);
    }

    public function create(): View
    {
        return view('campaigns.form', [
            'campaign' => new Campaign([
                'status' => 'inactive',
                'nearest_location_limit' => 5,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCampaign($request);

        $validated['status'] = $validated['status'] ?? 'inactive';
        $validated['nearest_location_limit'] = $validated['nearest_location_limit'] ?? 5;

        if (($validated['status'] ?? '') === 'active') {
            $this->deactivateOtherCampaigns();
        }

        $campaign = Campaign::create($validated);

        return $this->handleOptionalImport($request, $campaign, created: true);
    }

    public function edit(Campaign $campaign): View
    {
        return view('campaigns.form', [
            'campaign' => $campaign,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Campaign $campaign): RedirectResponse
    {
        $validated = $this->validateCampaign($request);

        if (isset($validated['status']) && $validated['status'] === 'active') {
            $this->deactivateOtherCampaigns($campaign->id);
        }

        $campaign->update($validated);

        return $this->handleOptionalImport($request, $campaign, created: false);
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        $campaign->delete();

        return redirect()
            ->route('campaigns.index')
            ->with('success', 'Campaign deleted successfully.');
    }

    public function activate(Campaign $campaign): RedirectResponse
    {
        $this->deactivateOtherCampaigns($campaign->id);
        $campaign->update(['status' => 'active']);

        return redirect()
            ->route('campaigns.index')
            ->with('success', "\"{$campaign->name}\" has been activated.")
            ->with('success_title', 'Campaign Activated');
    }

    public function deactivate(Campaign $campaign): RedirectResponse
    {
        $campaign->update(['status' => 'inactive']);

        return redirect()
            ->route('campaigns.index')
            ->with('success', "\"{$campaign->name}\" has been deactivated.")
            ->with('success_title', 'Campaign Deactivated');
    }

    private function validateCampaign(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'default_message' => 'nullable|string',
            'nearest_location_limit' => 'nullable|integer|min:1|max:20',
            'location_file' => 'nullable|file|mimes:xlsx,xls,csv,txt|max:10240',
        ]);
    }

    private function handleOptionalImport(Request $request, Campaign $campaign, bool $created): RedirectResponse
    {
        $actionTitle = $created ? 'Campaign Created' : 'Campaign Updated';
        $actionMessage = $created ? 'Campaign created successfully.' : 'Campaign updated successfully.';

        if (! $request->hasFile('location_file')) {
            return redirect()
                ->route('campaigns.index')
                ->with('success', $actionMessage)
                ->with('success_title', $actionTitle);
        }

        $import = new CampaignLocationsImport($campaign->id);
        Excel::import($import, $request->file('location_file'));

        if ($import->imported > 0) {
            $skipped = $import->skipped ? ", {$import->skipped} skipped" : '';
            $label = $import->imported === 1 ? '' : 's';

            return redirect()
                ->route('campaigns.locations.index', $campaign)
                ->with('success', "{$import->imported} location{$label} imported{$skipped}.")
                ->with('success_title', $actionTitle);
        }

        $warning = $import->errors[0]
            ?? 'No valid locations were imported. Check that your file has Block, Booth Name, Latitude, and Longitude columns.';

        return redirect()
            ->route('campaigns.edit', $campaign)
            ->with('warning', $warning)
            ->with('warning_title', 'Import Warning');
    }

    private function deactivateOtherCampaigns(?int $exceptId = null): void
    {
        if (config('whatsapp.allow_multiple_active_campaigns')) {
            return;
        }

        Campaign::query()
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->where('status', 'active')
            ->update(['status' => 'inactive']);
    }
}
