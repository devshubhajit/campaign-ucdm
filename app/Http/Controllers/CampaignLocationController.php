<?php

namespace App\Http\Controllers;

use App\Exports\CampaignLocationsExport;
use App\Imports\CampaignLocationsImport;
use App\Models\Campaign;
use App\Models\CampaignLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CampaignLocationController extends Controller
{
    public function index(Request $request, Campaign $campaign): View
    {
        $query = $campaign->locations()->latest();

        if ($search = $request->query('search')) {
            $query->where('booth_name', 'like', "%{$search}%");
        }

        if ($block = $request->query('block')) {
            $query->where('block', $block);
        }

        $locations = $query
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        $blocks = $campaign->locations()
            ->whereNotNull('block')
            ->distinct()
            ->orderBy('block')
            ->pluck('block');

        $editing = null;
        if ($editId = $request->query('edit')) {
            $editing = $campaign->locations()->find($editId);
        }

        return view('campaigns.locations', compact('campaign', 'locations', 'blocks', 'editing'));
    }

    public function store(Request $request, Campaign $campaign): RedirectResponse
    {
        $validated = $this->validateLocation($request);
        $validated['campaign_id'] = $campaign->id;

        CampaignLocation::create($validated);

        return redirect()
            ->route('campaigns.locations.index', $campaign)
            ->with('success', 'Location added successfully.');
    }

    public function update(Request $request, Campaign $campaign, CampaignLocation $location): RedirectResponse
    {
        abort_unless($location->campaign_id === $campaign->id, 404);

        $validated = $this->validateLocation($request, true);
        $location->update($validated);

        return redirect()
            ->route('campaigns.locations.index', array_filter([
                'campaign' => $campaign,
                'search' => $request->query('search'),
                'block' => $request->query('block'),
                'page' => $request->query('page'),
            ]))
            ->with('success', 'Location updated successfully.');
    }

    public function destroy(Campaign $campaign, CampaignLocation $location): RedirectResponse
    {
        abort_unless($location->campaign_id === $campaign->id, 404);

        $location->delete();

        return redirect()
            ->route('campaigns.locations.index', $campaign)
            ->with('success', 'Location deleted successfully.');
    }

    public function import(Request $request, Campaign $campaign): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        $import = new CampaignLocationsImport($campaign->id);
        Excel::import($import, $request->file('file'));

        if ($import->imported > 0) {
            return redirect()
                ->route('campaigns.locations.index', $campaign)
                ->with('success', "Import complete: {$import->imported} imported, {$import->skipped} skipped.")
                ->with('success_title', 'Import Successful');
        }

        return redirect()
            ->route('campaigns.locations.index', $campaign)
            ->with('warning', $import->errors[0] ?? 'No locations were imported. Please check your file format.')
            ->with('warning_title', 'Import Warning');
    }

    public function export(Campaign $campaign): BinaryFileResponse
    {
        $filename = 'campaign-'.$campaign->id.'-locations-'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new CampaignLocationsExport($campaign->id), $filename);
    }

    private function validateLocation(Request $request, bool $partial = false): array
    {
        if ($request->has('latitude')) {
            $request->merge(['latitude' => str_replace(',', '.', (string) $request->input('latitude'))]);
        }

        if ($request->has('longitude')) {
            $request->merge(['longitude' => str_replace(',', '.', (string) $request->input('longitude'))]);
        }

        $rules = [
            'block' => 'nullable|string|max:255',
            'sl_no' => 'nullable|string|max:50',
            'booth_name' => ($partial ? 'sometimes|' : '').'required|string|max:255',
            'latitude' => ($partial ? 'sometimes|' : '').'required|numeric|between:-90,90',
            'longitude' => ($partial ? 'sometimes|' : '').'required|numeric|between:-180,180',
            'google_map_link' => 'nullable|url|max:500',
        ];

        return $request->validate($rules);
    }
}
