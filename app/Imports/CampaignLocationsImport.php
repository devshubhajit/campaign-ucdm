<?php

namespace App\Imports;

use App\Models\CampaignLocation;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class CampaignLocationsImport implements ToCollection, WithHeadingRow
{
    public function __construct(
        private int $campaignId,
        public array $errors = [],
        public int $imported = 0,
        public int $skipped = 0,
    ) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            $boothName = $this->getValue($row, ['booth_name', 'booth name', 'boothname']);
            $latitude = str_replace(',', '.', (string) $this->getValue($row, ['latitude', 'lat', 'lattitude']));
            $longitude = str_replace(',', '.', (string) $this->getValue($row, ['longitude', 'lng', 'long']));

            if (empty($boothName)) {
                $this->errors[] = "Row {$rowNumber}: Booth Name is required.";
                $this->skipped++;

                continue;
            }

            if (! is_numeric($latitude) || ! is_numeric($longitude)) {
                $this->errors[] = "Row {$rowNumber}: Valid latitude and longitude are required.";
                $this->skipped++;

                continue;
            }

            $lat = (float) $latitude;
            $lng = (float) $longitude;

            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                $this->errors[] = "Row {$rowNumber}: Latitude/longitude out of valid range.";
                $this->skipped++;

                continue;
            }

            $googleMapLink = $this->getValue($row, ['google_map_link', 'google map link', 'googlemaplink', 'map_link']);

            if (empty($googleMapLink) || str_starts_with($googleMapLink, '=') || ! filter_var($googleMapLink, FILTER_VALIDATE_URL)) {
                $googleMapLink = CampaignLocation::generateGoogleMapLink($lat, $lng);
            }

            CampaignLocation::create([
                'campaign_id' => $this->campaignId,
                'block' => $this->getValue($row, ['block']),
                'sl_no' => $this->getValue($row, ['sl_no', 'sl no', 'slno', 'sl_no_']),
                'booth_name' => $boothName,
                'latitude' => $lat,
                'longitude' => $lng,
                'google_map_link' => $googleMapLink,
            ]);

            $this->imported++;
        }
    }

    private function getValue(Collection $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            $normalizedKey = strtolower(str_replace([' ', '.'], ['_', ''], $key));

            foreach ($row as $rowKey => $value) {
                $normalizedRowKey = strtolower(str_replace([' ', '.'], ['_', ''], (string) $rowKey));

                if ($normalizedRowKey === $normalizedKey && $value !== null && $value !== '') {
                    return trim((string) $value);
                }
            }
        }

        return null;
    }
}
