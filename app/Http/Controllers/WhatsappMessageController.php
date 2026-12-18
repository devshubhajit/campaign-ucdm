<?php

namespace App\Http\Controllers;

use App\Models\WhatsappMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsappMessageController extends Controller
{
    public function index(Request $request): View
    {
        $query = WhatsappMessage::query()
            ->with('campaign:id,name')
            ->latest();

        if ($phone = $request->query('phone_number')) {
            $query->where(function ($builder) use ($phone) {
                $builder->where('phone_number', 'like', "%{$phone}%")
                    ->orWhere('sender_phone', 'like', "%{$phone}%")
                    ->orWhere('receiver_phone', 'like', "%{$phone}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($direction = $request->query('direction')) {
            $query->where('direction', $direction);
        }

        if ($campaignId = $request->query('campaign_id')) {
            $query->where('campaign_id', $campaignId);
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        $logs = $query->paginate($perPage)->withQueryString();

        return view('whatsapp.logs', compact('logs'));
    }

    public function clearOld(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'days' => 'required|integer|min:1|max:365',
        ]);

        $deleted = WhatsappMessage::query()
            ->where('created_at', '<', now()->subDays($validated['days']))
            ->delete();

        return redirect()
            ->route('whatsapp-logs.index')
            ->with('success', "Deleted {$deleted} log entries older than {$validated['days']} days.");
    }
}
