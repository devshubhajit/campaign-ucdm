<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignLocation;
use App\Models\FactSheetEntry;
use App\Models\WhatsappMessage;
use App\Models\WhatsappSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user?->isCaaOfficer()) {
            return redirect()->route('caa-operations.index');
        }

        if ($user?->isAdditionalAccount()) {
            return $this->additionalAccountDashboard($user);
        }

        $activeCampaign = Campaign::query()->where('status', 'active')->first();
        $whatsapp = WhatsappSetting::current();

        $messageDayCounts = WhatsappMessage::query()
            ->where('created_at', '>=', today()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $messagesLast7Days = collect(range(6, 0))->map(function (int $daysAgo) use ($messageDayCounts) {
            $date = today()->subDays($daysAgo);

            return [
                'label' => $date->format('D'),
                'full' => $date->format('M j'),
                'count' => (int) ($messageDayCounts[$date->toDateString()] ?? 0),
            ];
        })->values();

        $campaignStatusBreakdown = Campaign::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        $locationsByCampaign = Campaign::query()
            ->withCount('locations')
            ->orderByDesc('locations_count')
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name'])
            ->map(fn (Campaign $campaign) => [
                'name' => $campaign->name,
                'count' => (int) $campaign->locations_count,
            ])
            ->values();

        $messageDirectionBreakdown = WhatsappMessage::query()
            ->select('direction', DB::raw('COUNT(*) as total'))
            ->groupBy('direction')
            ->pluck('total', 'direction')
            ->map(fn ($total) => (int) $total);

        $mapLocations = CampaignLocation::query()
            ->with('campaign:id,name,status')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['id', 'campaign_id', 'block', 'booth_name', 'latitude', 'longitude', 'google_map_link'])
            ->map(function (CampaignLocation $location) {
                $lat = (float) $location->latitude;
                $lng = (float) $location->longitude;

                // Fix accidentally swapped lat/lng values.
                if ($lat > 50 && $lng < 50) {
                    [$lat, $lng] = [$lng, $lat];
                }

                // Keep points roughly within West Bengal bounds.
                if ($lat < 20.5 || $lat > 28.0 || $lng < 85.5 || $lng > 91.0) {
                    return null;
                }

                return [
                    'id' => $location->id,
                    'campaign_id' => $location->campaign_id,
                    'campaign' => $location->campaign?->name ?? 'Unknown campaign',
                    'campaign_status' => $location->campaign?->status ?? 'inactive',
                    'block' => $location->block,
                    'booth_name' => $location->booth_name,
                    'lat' => round($lat, 6),
                    'lng' => round($lng, 6),
                    'map_link' => $location->google_map_link
                        ?: CampaignLocation::generateGoogleMapLink($lat, $lng),
                ];
            })
            ->filter()
            ->values();

        $palette = ['#0f766e', '#0284c7', '#d97706', '#7c3aed', '#be123c', '#15803d', '#0369a1', '#b45309'];

        $mapCampaigns = $mapLocations
            ->groupBy('campaign_id')
            ->map(function ($rows, $campaignId) {
                $first = $rows->first();

                return [
                    'id' => (int) $campaignId,
                    'name' => $first['campaign'] ?? 'Unknown campaign',
                    'status' => $first['campaign_status'] ?? 'inactive',
                    'count' => $rows->count(),
                ];
            })
            ->sortBy('name')
            ->values()
            ->map(function (array $campaign, int $index) use ($palette) {
                $campaign['color'] = $palette[$index % count($palette)];

                return $campaign;
            })
            ->values();

        $colorByCampaignId = $mapCampaigns->mapWithKeys(
            fn (array $campaign) => [(string) $campaign['id'] => $campaign['color']]
        );

        $mapLocations = $mapLocations->map(function (array $location) use ($colorByCampaignId) {
            $location['color'] = $colorByCampaignId[(string) $location['campaign_id']] ?? '#0f766e';

            return $location;
        })->values();

        return view('dashboard', [
            'stats' => [
                'campaigns' => Campaign::query()->count(),
                'active_campaigns' => Campaign::query()->where('status', 'active')->count(),
                'locations' => CampaignLocation::query()->count(),
                'messages_today' => WhatsappMessage::query()->whereDate('created_at', today())->count(),
            ],
            'activeCampaign' => $activeCampaign,
            'whatsappActive' => $whatsapp && $whatsapp->status === 'active',
            'recentCampaigns' => Campaign::query()
                ->withCount('locations')
                ->latest()
                ->limit(5)
                ->get(),
            'chartData' => [
                'messagesLast7Days' => $messagesLast7Days,
                'campaignStatus' => [
                    'active' => (int) ($campaignStatusBreakdown['active'] ?? 0),
                    'inactive' => (int) ($campaignStatusBreakdown['inactive'] ?? 0),
                ],
                'locationsByCampaign' => $locationsByCampaign,
                'messageDirection' => [
                    'incoming' => (int) ($messageDirectionBreakdown['incoming'] ?? 0),
                    'outgoing' => (int) ($messageDirectionBreakdown['outgoing'] ?? 0),
                ],
            ],
            'mapData' => [
                'locations' => $mapLocations,
                'campaigns' => $mapCampaigns,
                'geojsonUrl' => asset('geo/west-bengal.geojson'),
                'center' => [23.8, 87.9],
                'zoom' => 7,
            ],
        ]);
    }

    private function additionalAccountDashboard($user): View
    {
        $user->loadMissing('department');

        $totalEntries = FactSheetEntry::query()->where('user_id', $user->id)->count();
        $entriesThisMonth = FactSheetEntry::query()
            ->where('user_id', $user->id)
            ->whereBetween('entry_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->count();
        $todayEntry = FactSheetEntry::query()
            ->where('user_id', $user->id)
            ->whereDate('entry_date', today())
            ->first();
        $recentEntries = FactSheetEntry::query()
            ->with('department')
            ->where('user_id', $user->id)
            ->latest('entry_date')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard-additional', [
            'department' => $user->department,
            'stats' => [
                'total_entries' => $totalEntries,
                'entries_this_month' => $entriesThisMonth,
                'today_filled' => (bool) $todayEntry,
            ],
            'todayEntry' => $todayEntry,
            'recentEntries' => $recentEntries,
        ]);
    }
}
