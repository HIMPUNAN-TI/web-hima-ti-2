<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Services\CloudflareR2Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class BankAccountController extends Controller
{
    public function index()
    {
        $bankAccounts = BankAccount::latest()->get();
        return view('admin.bank_accounts.index', [
            'title' => 'Rekening Pembayaran',
            'bankAccounts' => $bankAccounts,
        ]);
    }

    public function create()
    {
        return view('admin.bank_accounts.create', [
            'title' => 'Tambah Rekening Pembayaran',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bank_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:100',
            'account_name' => 'required|string|max:150',
            'instructions' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
            'qr_code_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $qrCodeName = null;
        if ($request->hasFile('qr_code_image')) {
            $qrCodeName = CloudflareR2Service::uploadPublicAsset(
                $request->file('qr_code_image'),
                'bank_qr',
                'images/bank_qr',
                'qr'
            );
        }

        BankAccount::create([
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_name' => $validated['account_name'],
            'instructions' => $validated['instructions'] ?? null,
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : true,
            'qr_code_image' => $qrCodeName,
        ]);

        return redirect()->route('bank-accounts.index')->with('success', 'Rekening pembayaran berhasil ditambahkan.');
    }

    public function edit(BankAccount $bankAccount)
    {
        return view('admin.bank_accounts.edit', [
            'title' => 'Edit Rekening Pembayaran',
            'bankAccount' => $bankAccount,
        ]);
    }

    public function update(Request $request, BankAccount $bankAccount)
    {
        $validated = $request->validate([
            'bank_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:100',
            'account_name' => 'required|string|max:150',
            'instructions' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
            'qr_code_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $qrCodeName = $bankAccount->qr_code_image;
        if ($request->hasFile('qr_code_image')) {
            $qrCodeName = CloudflareR2Service::uploadPublicAsset(
                $request->file('qr_code_image'),
                'bank_qr',
                'images/bank_qr',
                'qr',
                $qrCodeName
            );
        }

        $bankAccount->update([
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_name' => $validated['account_name'],
            'instructions' => $validated['instructions'] ?? null,
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : false,
            'qr_code_image' => $qrCodeName,
        ]);

        return redirect()->route('bank-accounts.index')->with('success', 'Rekening pembayaran berhasil diperbarui.');
    }

    public function destroy(BankAccount $bankAccount)
    {
        CloudflareR2Service::deletePublicAsset($bankAccount->qr_code_image, 'bank_qr', 'images/bank_qr');

        $bankAccount->delete();

        return redirect()->route('bank-accounts.index')->with('success', 'Rekening pembayaran berhasil dihapus.');
    }

    public function toggleActive(BankAccount $bankAccount)
    {
        $bankAccount->update([
            'is_active' => !$bankAccount->is_active,
        ]);

        $statusStr = $bankAccount->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->back()->with('success', "Rekening {$bankAccount->bank_name} berhasil {$statusStr}.");
    }
}
