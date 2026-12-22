<?php

namespace App\Http\Controllers;

use App\Models\CoverageArea;
use App\Models\InventoryItem;
use App\Models\PonDevice;
use App\Models\RouterBackup;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\MikrotikService;
use App\Services\NotificationIntegrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminOperationsController extends Controller
{
    public function payments(): View
    {
        return view('admin.payments', [
            'payments' => \App\Models\Payment::with('invoice.subscriber')->latest('paid_at')->paginate(20),
            'total' => \App\Models\Payment::sum('amount'),
        ]);
    }

    public function inventory(): View
    {
        return view('admin.inventory', [
            'items' => InventoryItem::with('subscriber')->latest()->paginate(20),
            'subscribers' => Subscriber::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeInventory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:150', 'unique:inventory_items,serial_number'],
            'status' => ['required', 'in:available,assigned,maintenance,retired'],
            'subscriber_id' => ['nullable', 'exists:subscribers,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if (! empty($data['subscriber_id'])) {
            $data['status'] = 'assigned';
        }
        InventoryItem::create($data);

        return back()->with('success', 'Inventory item saved.');
    }

    public function updateInventory(Request $request, InventoryItem $item): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:available,assigned,maintenance,retired'],
            'subscriber_id' => ['nullable', 'exists:subscribers,id'],
        ]);
        if ($data['status'] !== 'assigned') {
            $data['subscriber_id'] = null;
        } elseif (! $data['subscriber_id']) {
            return back()->withErrors(['subscriber_id' => 'Choose a subscriber before assigning equipment.']);
        }
        $item->update($data);

        return back()->with('success', 'Inventory assignment updated.');
    }

    public function pon(): View
    {
        return view('admin.pon', ['devices' => PonDevice::latest()->paginate(20)]);
    }

    public function storePon(Request $request): RedirectResponse
    {
        PonDevice::create($request->validate([
            'name' => ['required', 'string', 'max:150'],
            'vendor' => ['required', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:150'],
            'management_ip' => ['nullable', 'ip'],
            'location' => ['nullable', 'string', 'max:255'],
            'port_count' => ['required', 'integer', 'min:1', 'max:4096'],
            'status' => ['required', 'in:active,maintenance,offline'],
        ]));

        return back()->with('success', 'PON device saved.');
    }

    public function coverage(): View
    {
        $subscribers = Subscriber::whereNotNull('latitude')->whereNotNull('longitude')
            ->get(['id', 'name', 'pppoe_username', 'status', 'latitude', 'longitude']);
        $areas = CoverageArea::where('is_active', true)->get();

        return view('admin.coverage', compact('subscribers', 'areas'));
    }

    public function storeCoverage(Request $request): RedirectResponse
    {
        CoverageArea::create($request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:50', 'max:100000'],
        ]) + ['is_active' => true]);

        return back()->with('success', 'Coverage area added to the map.');
    }

    public function staff(): View
    {
        return view('admin.staff', ['staff' => User::whereNotNull('staff_role')->orderBy('name')->paginate(20)]);
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'staff_role' => ['required', 'in:operator,viewer'],
        ]);
        $data['password'] = Hash::make($data['password']);
        User::create($data);

        return back()->with('success', 'Staff account created.');
    }

    public function integrations(): View
    {
        return view('admin.integrations', [
            'status' => [
                'PayMongo' => (bool) config('services.paymongo.secret_key') && (bool) config('services.paymongo.webhook_secret'),
                'MikroTik' => (bool) config('services.mikrotik.url') && (bool) config('services.mikrotik.username') && (bool) config('services.mikrotik.password'),
                'Semaphore SMS' => (bool) config('services.semaphore.api_key'),
                'Telegram' => (bool) config('services.telegram.bot_token'),
                'Direct SMS' => false,
            ],
        ]);
    }

    public function testSemaphore(Request $request, NotificationIntegrationService $integrations): RedirectResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:40']]);
        $integrations->sendSms($data['phone'], 'NetBill test: Semaphore SMS integration is connected.');

        return back()->with('success', 'Test SMS sent.');
    }

    public function testTelegram(Request $request, NotificationIntegrationService $integrations): RedirectResponse
    {
        $data = $request->validate(['chat_id' => ['required', 'string', 'max:100']]);
        $integrations->sendTelegram($data['chat_id'], 'NetBill test: Telegram integration is connected.');

        return back()->with('success', 'Test Telegram message sent.');
    }

    public function backups(): View
    {
        return view('admin.backups', ['backups' => RouterBackup::with('creator')->latest()->paginate(20)]);
    }

    public function createBackup(Request $request, MikrotikService $mikrotik): RedirectResponse
    {
        $contents = $mikrotik->exportConfiguration();
        $path = 'router-backups/'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.rsc';
        Storage::disk('local')->put($path, $contents);
        RouterBackup::create([
            'created_by' => $request->user()->id,
            'kind' => 'backup',
            'file_path' => $path,
            'original_name' => basename($path),
            'sha256' => hash('sha256', $contents),
            'file_size' => strlen($contents),
        ]);

        return back()->with('success', 'Sensitive-data-excluded RouterOS export saved privately.');
    }

    public function stageRestore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'restore_file' => ['required', 'file', 'max:2048', 'extensions:rsc,txt'],
        ]);
        $contents = file_get_contents($data['restore_file']->getRealPath());
        if (! is_string($contents) || trim($contents) === '' || ! preg_match('/(^|\R)\s*\/[a-z0-9-]+/i', $contents)) {
            return back()->withErrors(['restore_file' => 'This does not look like a RouterOS text export (.rsc).']);
        }

        $path = 'router-backups/staged-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.rsc';
        Storage::disk('local')->put($path, $contents);
        RouterBackup::create([
            'created_by' => $request->user()->id,
            'kind' => 'restore-staged',
            'file_path' => $path,
            'original_name' => basename($data['restore_file']->getClientOriginalName()),
            'sha256' => hash('sha256', $contents),
            'file_size' => strlen($contents),
        ]);

        return back()->with('success', 'Restore file staged privately. Review it and import it on the intended router from RouterOS terminal.');
    }

    public function downloadBackup(RouterBackup $backup): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($backup->file_path), 404);

        return Storage::disk('local')->download($backup->file_path, basename($backup->original_name ?? $backup->file_path));
    }
}
