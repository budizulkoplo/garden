<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetDepreciation;
use App\Models\AssetTransaction;
use App\Models\AssetTransactionItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssetController extends Controller
{
    private const TRANSACTION_CODES = [
        '4000' => '4000 - Penambahan Aset',
        '4000-01' => '4000-01 - Peralatan',
        '4000-02' => '4000-02 - Kendaraan',
    ];

    public function index(): View
    {
        return view('modules.assets-index', [
            'pageTitle' => 'Aset',
            'transactions' => AssetTransaction::query()
                ->withCount('assets')
                ->with('creator')
                ->latest('tanggal')
                ->latest('id')
                ->limit(100)
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('modules.assets-create', [
            'pageTitle' => 'Tambah Transaksi Aset',
            'notaNumber' => $this->generateNotaNumberValue(),
            'transactionCodes' => self::TRANSACTION_CODES,
        ]);
    }

    public function generateNotaNumber(): JsonResponse
    {
        return response()->json(['success' => true, 'nota_no' => $this->generateNotaNumberValue()]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $request->merge([
            'vendor_id' => filled($request->input('vendor_id')) ? trim((string) $request->input('vendor_id')) : null,
            'idrek' => trim((string) $request->input('idrek')),
        ]);

        $validated = $request->validate([
            'nota_no' => ['required', 'string', 'max:50'],
            'namatransaksi' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'vendor_id' => ['nullable', 'string', 'max:255'],
            'idrek' => ['required', 'string', 'max:255'],
            'paymen_method' => ['required', Rule::in(['cash', 'tempo'])],
            'tgl_tempo' => ['nullable', 'date', 'required_if:paymen_method,tempo'],
            'bukti_nota' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5000'],
            'ppn' => ['nullable', 'numeric', 'min:0'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'transactions' => ['required', 'array', 'min:1'],
            'transactions.*.idkodetransaksi' => ['required', Rule::in(array_keys(self::TRANSACTION_CODES))],
            'transactions.*.description' => ['required', 'string', 'max:255'],
            'transactions.*.nominal' => ['required', 'numeric', 'min:0'],
            'transactions.*.jml' => ['required', 'numeric', 'min:1'],
            'assets' => ['required', 'array', 'min:1'],
            'assets.*.nama_aset' => ['required', 'string', 'max:255'],
            'assets.*.tanggal_mulai_susut' => ['required', 'date'],
            'assets.*.umur_ekonomis' => ['required', 'integer', 'min:1'],
            'assets.*.nilai_residu' => ['nullable', 'numeric', 'min:0'],
            'assets.*.metode_penyusutan' => ['required', Rule::in(['garis_lurus', 'saldo_menurun'])],
            'assets.*.persentase_susut' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'assets.*.lokasi' => ['nullable', 'string', 'max:100'],
            'assets.*.pic' => ['nullable', 'string', 'max:100'],
            'assets.*.keterangan' => ['nullable', 'string'],
        ]);

        $subtotal = round((float) $validated['subtotal'], 2);
        $ppn = round((float) ($validated['ppn'] ?? 0), 2);
        $diskon = round((float) ($validated['diskon'] ?? 0), 2);
        $total = round($subtotal + $ppn - $diskon, 2);
        if ($total <= 0) {
            throw ValidationException::withMessages(['subtotal' => 'Grand total transaksi harus lebih dari 0.']);
        }

        $receiptPath = $request->file('bukti_nota')->store('asset-receipts', 'public');
        if ($receiptPath === false) {
            throw ValidationException::withMessages(['bukti_nota' => 'Bukti nota gagal disimpan.']);
        }

        try {
            $transaction = DB::transaction(function () use ($validated, $subtotal, $ppn, $diskon, $total, $receiptPath, $request): AssetTransaction {
                $assetTransaction = AssetTransaction::query()->create([
                    'company_unit_id' => (int) $request->session()->get('company_unit_id'),
                    'nota_no' => $validated['nota_no'],
                    'namatransaksi' => $validated['namatransaksi'],
                    'tanggal' => $validated['tanggal'],
                    'vendor_name' => $validated['vendor_id'] ?? null,
                    'rekening_name' => $validated['idrek'],
                    'paymen_method' => $validated['paymen_method'],
                    'tgl_tempo' => $validated['paymen_method'] === 'tempo' ? ($validated['tgl_tempo'] ?? null) : null,
                    'subtotal' => $subtotal,
                    'ppn' => $ppn,
                    'diskon' => $diskon,
                    'total' => $total,
                    'status' => $validated['paymen_method'] === 'cash' ? 'paid' : 'open',
                    'bukti_nota' => $receiptPath,
                    'created_by' => (int) $request->session()->get('user_id'),
                ]);

                foreach ($validated['transactions'] as $item) {
                    AssetTransactionItem::query()->create([
                        'asset_transaction_id' => $assetTransaction->id,
                        'idkodetransaksi' => $item['idkodetransaksi'],
                        'description' => $item['description'],
                        'nominal' => $item['nominal'],
                        'jml' => $item['jml'],
                        'total' => round((float) $item['nominal'] * (float) $item['jml'], 2),
                    ]);
                }

                $pricePerAsset = $total / count($validated['assets']);
                foreach ($validated['assets'] as $assetData) {
                    $asset = Asset::query()->create([
                        'company_unit_id' => (int) $request->session()->get('company_unit_id'),
                        'asset_transaction_id' => $assetTransaction->id,
                        'kode_aset' => Asset::generateKodeAset(),
                        'nama_aset' => $assetData['nama_aset'],
                        'idkodetransaksi' => $validated['transactions'][0]['idkodetransaksi'],
                        'tanggal_pembelian' => $validated['tanggal'],
                        'tanggal_mulai_susut' => $assetData['tanggal_mulai_susut'],
                        'harga_perolehan' => $pricePerAsset,
                        'nilai_residu' => $assetData['nilai_residu'] ?? 0,
                        'umur_ekonomis' => $assetData['umur_ekonomis'],
                        'metode_penyusutan' => $assetData['metode_penyusutan'],
                        'persentase_susut' => $assetData['persentase_susut'] ?? null,
                        'status' => 'aktif',
                        'lokasi' => $assetData['lokasi'] ?? null,
                        'pic' => $assetData['pic'] ?? null,
                        'keterangan' => $assetData['keterangan'] ?? null,
                    ]);

                    $this->generateFirstDepreciation($asset);
                }

                return $assetTransaction;
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($receiptPath);
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Transaksi aset gagal disimpan.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Transaksi aset berhasil disimpan.',
            'asset_transaction_id' => $transaction->id,
        ]);
    }

    private function generateFirstDepreciation(Asset $asset): void
    {
        $period = $asset->tanggal_mulai_susut->copy()->startOfMonth();
        $depreciation = min(
            (float) $asset->calculateMonthlyDepreciation(),
            max(0, (float) $asset->harga_perolehan - (float) $asset->nilai_residu)
        );

        AssetDepreciation::query()->create([
            'asset_id' => $asset->id,
            'periode' => $period,
            'bulan_ke' => 1,
            'nilai_penyusutan' => $depreciation,
            'akumulasi_penyusutan' => $depreciation,
            'nilai_buku' => (float) $asset->harga_perolehan - $depreciation,
            'status' => 'terbentuk',
            'keterangan' => 'Penyusutan pertama',
        ]);
    }

    private function generateNotaNumberValue(): string
    {
        $prefix = 'AST-' . session('company_unit_id') . '-' . now()->format('Ym');
        $last = AssetTransaction::query()->where('nota_no', 'like', $prefix . '-%')->orderByDesc('nota_no')->first();
        $next = $last ? ((int) substr($last->nota_no, -4)) + 1 : 1;

        return $prefix . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
