<?php

namespace App\Http\Controllers;

use App\Exceptions\BackendUnavailableException;
use App\Services\BackendApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PortalExpansionController extends Controller
{
    /**
     * Normalisasi input: terima kode CERT-..., kode tiket EVT-..., atau URL lengkap hasil scan QR.
     */
    protected function normalizeCertificateInput(string $raw): string
    {
        $raw = strtoupper(trim(rawurldecode($raw)));
        if (preg_match('/(CERT-[A-Z0-9\-]+|EVT-[A-Z0-9\-]+)/', $raw, $m)) {
            return rtrim($m[1], '-');
        }

        return preg_replace('/[^A-Z0-9\-]/', '', $raw) ?? '';
    }

    public function verifyCertificateForm(Request $request)
    {
        $code = $this->normalizeCertificateInput((string) $request->query('code', ''));
        if ($code !== '') {
            return redirect()->route('portal.certificate.verify', ['certCode' => $code]);
        }

        BackendApiClient::assertHealthy();

        return view('portal.certificate-verify', [
            'valid' => null,
            'certificate' => null,
            'code' => '',
            'searched' => false,
        ]);
    }

    public function verifyCertificate(string $certCode)
    {
        $normalized = $this->normalizeCertificateInput($certCode);
        if ($normalized === '') {
            return redirect()->route('portal.certificate.form');
        }

        try {
            $data = BackendApiClient::get('certificates/' . urlencode($normalized));
        } catch (BackendUnavailableException $e) {
            throw $e;
        } catch (\Throwable) {
            $data = ['valid' => false, 'certificate' => null];
        }

        return view('portal.certificate-verify', [
            'valid' => (bool) ($data['valid'] ?? false),
            'certificate' => $data['certificate'] ?? null,
            'code' => $normalized,
            'searched' => true,
        ]);
    }

    // =========================================================================
    // DIRA STORE (MERCHANDISE & PDH EKRAF)
    // =========================================================================

    public function store()
    {
        $data = BackendApiClient::get('store');

        return view('portal.store', [
            'products' => $data['products'] ?? [],
        ]);
    }

    public function submitStoreOrder(Request $request)
    {
        $portalUser = session('portal_user');
        $validated = $request->validate([
            'merchandise_product_id' => 'required|integer',
            'buyer_name' => 'required|string|max:120',
            'buyer_nim' => 'nullable|string|max:30',
            'buyer_email' => 'required|email|max:120',
            'buyer_phone' => 'required|string|max:25',
            'size' => 'nullable|string|max:20',
            'quantity' => 'required|integer|min:1|max:20',
            'notes' => 'nullable|string|max:500',
        ]);

        $validated['user_id'] = $portalUser['id'] ?? null;
        $res = BackendApiClient::post('store/order', $validated);

        return redirect()
            ->route('portal.store.order', $res['order_code'])
            ->with('success', 'Pesanan Dira Store berhasil dibuat. Silakan selesaikan pembayaran.');
    }

    public function showStoreOrder(string $code)
    {
        $data = BackendApiClient::get('store/orders/' . urlencode(strtoupper(trim($code))));

        return view('portal.store-order', [
            'order' => $data['order'],
            'midtransClientKey' => $data['midtrans_client_key'] ?? '',
            'midtransSnapJs' => $data['midtrans_snap_js'] ?? '',
            'isMidtransReal' => (bool) ($data['is_midtrans_real'] ?? false),
        ]);
    }

    public function uploadStoreProof(Request $request, string $code)
    {
        $request->validate([
            'proof_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $path = $request->file('proof_image')->store('dira-store-proofs', 'public');

        try {
            $res = BackendApiClient::post('store/orders/' . urlencode(strtoupper(trim($code))) . '/proof', [
                'proof_image' => $path,
            ]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        return redirect()
            ->route('portal.store.order', $code)
            ->with('success', $res['message'] ?? 'Bukti transfer berhasil diunggah.');
    }

    // =========================================================================
    // E-VOTING PEMIRA HIMADIRA (LUBER JURDIL + LIVE QUICK COUNT)
    // =========================================================================

    public function pemira()
    {
        $portalUser = session('portal_user');
        $query = array_filter([
            'user_id' => $portalUser['id'] ?? null,
            'nim' => $portalUser['nim'] ?? null,
        ]);

        $data = BackendApiClient::get('pemira', $query);

        return view('portal.pemira', [
            'portalUser' => $portalUser,
            'election' => $data['election'] ?? null,
        ]);
    }

    public function pemiraLive()
    {
        $portalUser = session('portal_user');
        $query = array_filter([
            'user_id' => $portalUser['id'] ?? null,
            'nim' => $portalUser['nim'] ?? null,
        ]);

        return response()->json(BackendApiClient::get('pemira', $query));
    }

    public function castVote(Request $request, string $slug)
    {
        $portalUser = session('portal_user');
        if (empty($portalUser['id'])) {
            return redirect()->route('portal.login', ['redirect' => '/pemira'])
                ->with('error', 'Silakan masuk menggunakan akun mahasiswa/pengurus untuk memberikan suara.');
        }

        $validated = $request->validate([
            'candidate_id' => 'required|integer',
            'confirm_pledge' => 'accepted',
        ], [
            'confirm_pledge.accepted' => 'Silakan centang pernyataan konfirmasi sebelum mengirim suara sah.',
        ]);

        $res = BackendApiClient::post('pemira/' . urlencode($slug) . '/vote', [
            'user_id' => (int) $portalUser['id'],
            'candidate_id' => (int) $validated['candidate_id'],
        ]);

        return redirect()->route('portal.pemira')->with('success', $res['message'] ?? 'Suara Anda berhasil dicatat!');
    }
}
