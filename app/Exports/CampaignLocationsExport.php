<?php

namespace App\Exports;

use App\Models\CampaignLocation;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CampaignLocationsExport implements FromCollection, WithHeadings
{
    public function __construct(private int $campaignId) {}

    public function collection(): Collection
    {
        return CampaignLocation::query()
            ->where('campaign_id', $this->campaignId)
            ->orderBy('block')
            ->orderBy('sl_no')
            ->get()
            ->map(fn (CampaignLocation $location) => [
                'block' => $location->block,
                'sl_no' => $location->sl_no,
                'booth_name' => $location->booth_name,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'google_map_link' => $location->google_map_link,
            ]);
    }

    public function headings(): array
    {
        return ['Block', 'Sl No.', 'Booth Name', 'Latitude', 'Longitude', 'Google Map Link'];
    }
}
