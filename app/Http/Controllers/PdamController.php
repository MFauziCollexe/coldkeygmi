<?php

namespace App\Http\Controllers;

use App\Models\Pdam;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class PdamController extends Controller
{
    public function index(Request $request)
    {
        $query = Pdam::query();

        $bulan = $request->get('bulan', now()->format('Y-m'));
        if (
            ! preg_match('/^\d{4}-\d{2}$/', (string) $bulan)
            || ! checkdate((int) substr($bulan, 5, 2), 1, (int) substr($bulan, 0, 4))
        ) {
            $bulan = now()->format('Y-m');
        }
        $monthStart = Carbon::createFromFormat('Y-m-d', $bulan.'-01');
        $query
            ->where('tanggal', '>=', $monthStart->toDateString())
            ->where('tanggal', '<', $monthStart->copy()->addMonth()->toDateString());

        $records = $query
            ->select([
                'id',
                'tanggal',
                'jam_1',
                'meter_1',
                'jam_2',
                'meter_2',
                'foto_path_1',
                'foto_path_2',
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('GMIUM/Pdam/Index', [
            'records' => $records,
            'filters' => [
                'bulan' => $bulan,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'meter' => ['required', 'numeric'],
            'foto' => ['nullable', 'image', 'max:5120'],
        ]);

        $now = now();
        $record = Pdam::firstOrNew(['tanggal' => $now->toDateString()]);

        if ((int) $now->format('H') < 12) {
            $record->jam_1 = $now->format('H:i');
            $record->meter_1 = $validated['meter'];
            $reading = '1';
            if ($request->hasFile('foto')) {
                $record->foto_path_1 = $request->file('foto')->store('pdam', 'public');
            }
        } else {
            $record->jam_2 = $now->format('H:i');
            $record->meter_2 = $validated['meter'];
            $reading = '2';
            if ($request->hasFile('foto')) {
                $record->foto_path_2 = $request->file('foto')->store('pdam', 'public');
            }
        }

        $record->save();

        return back()->with('success', "Data PDAM (pembacaan {$reading}) berhasil disimpan.");
    }
}
