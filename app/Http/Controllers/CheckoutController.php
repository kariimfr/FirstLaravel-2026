<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Checkout;
use App\Models\CheckoutBook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\Midtrans\CreateSnapTokenService;
use Barryvdh\DomPDF\Facade\Pdf;


class CheckoutController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            // selected_cart berbentuk arry, min 1 yang di pilih
            'selected_carts' => ['required', 'array', 'min:1'],
            'selected_carts.*' => ['exists:carts,id']
        ]);
        $cartData = Cart::where('user_id', Auth::user()->id)
            ->whereIn('id', $request->selected_carts)
            ->with(['book', 'subscriptionPackage'])->get();
        if ($cartData->isEmpty()) {
            return redirect()->back()->with('error', 'data keranjag anda tidak di temukan!');
        }

        $prices = $cartData->mapWithKeys(fn($row) => [
            $row->id => $row->subscription_package_id == NULL ? $row->book->price :
                $row->subscriptionPackage->price
        ]);
        $totalPrice = $prices->sum();

        // mulai transaksi database
        DB::beginTransaction();
        try {
            // tambah data ke chechkout 
            // 1
            $checkout = Checkout::create([
                'user_id' => Auth::user()->id,
                'total_book' => $cartData->count(),
                'total_book_price' => $totalPrice,
                'total_price' => $totalPrice,
                'status' => 'pending',
                'order_code' => 'ORD-' . time(), // bikin code unik dari waktu 
            ]);

            // 2. buat chekout book, sebnyak buku yang di ceklis(loopinh, lebih dari 1)
            foreach ($cartData as $item) {
                CheckoutBook::create([
                    'book_id' => $item->book_id,
                    'checkout_id' => $checkout->id,
                    'subscription_package_id' => $item->subscription_package_id,
                    'price' => $prices[$item->id], // dicari harga dari $prices sesuai id nya
                ]);
            }

            // 3. hapus seluruh id ite keranjang [] yang di CO
            Cart::where('user_id', Auth::user()->id)->whereIn('id', $request->selected_carts)->delete();
            // jika step 1-3 berhasil, sahkan/simpan ke DB
            DB::commit();
            // minta snap code melalui route yang sudah dibuat
            return redirect()->route('checkouts.show', $checkout->id);
        } catch (\Throwable $th) {
            // jika error di try, makan CTRL Z perubahan di db ketarik lagi 
            DB::rollback();
            dd($th); // cek detail error, digunakan ketika hanya jika proyek belum di hosting
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $checkout = Checkout::findOrFail($id);
        $snapToken = $checkout->snap_token;
        if (is_null($snapToken)) {
            // If snap token is still NULL, generate snap token and save it to database

            $midtrans = new CreateSnapTokenService($checkout);
            $snapToken = $midtrans->getSnapToken();

            $checkout->snap_token = $snapToken;
            $checkout->save();
        }

        return view('user.checkouts.show', compact('checkout', 'snapToken'));
    }


    public function exportPdf($id)
    {
        // Hapus 'checkout' dari with() karena relasinya salah, cukup ambil checkoutBooks.book
        $checkout = Checkout::where('id', $id)->with(['checkoutBooks.book'])->first();
        $pdf = Pdf::loadView('user.checkouts.pdf', compact('checkout'));

        return $pdf->download($checkout['order_code'] . '.pdf');
    }

    // method notification - berubah sesuai checkout an kita 
    public function notification(Request $request)
    {
        // Ambil data payload dari Midtrans
        $payload = $request->getContent();
        $notification = json_decode($payload);

        $validSignatureKey = hash("sha512", $notification->order_id . $notification->status_code . $notification->gross_amount . config('midtrans.server_key'));

        if ($notification->signature_key !== $validSignatureKey) {
            return response()->json(['message' => 'Invalid signature key'], 403);
        }

        $transactionStatus = $notification->transaction_status;
        $type = $notification->payment_type;
        $orderId = $notification->order_id;
        $fraud = $notification->fraud_status;

        // Cari data checkout berdasarkan order_code
        $checkout = Checkout::where('order_code', $orderId)->first();

        if (!$checkout) {
            return response()->json(['message' => 'Checkout not found'], 404);
        }

        // Logika perubahan status berdasarkan respon Midtrans
        if ($transactionStatus == 'capture') {
            if ($fraud == 'challenge') {
                $checkout->status = 'pending';
            } else if ($fraud == 'accept') {
                $checkout->status = 'paid';
            }
        } else if ($transactionStatus == 'settlement') {
            $checkout->status = 'paid';
        } else if ($transactionStatus == 'pending') {
            $checkout->status = 'pending';
        } else if ($transactionStatus == 'deny' || $transactionStatus == 'expire' || $transactionStatus == 'cancel') {
            $checkout->status = 'failed';
        }

        // Simpan perubahan ke database
        $checkout->save();

        return response()->json(['message' => 'Notification successfully processed']);
    }

    // public function exportPdf($id)
    // {
    //     $checkout = Checkout::where('id', $id)->with(['checkoutBooks.book'])->first();

    //     // Validasi tambahan: Jika data tidak ada atau belum lunas, batalkan
    //     if (!$checkout || $checkout->status !== 'paid') {
    //         return redirect()->back()->with('error', 'Struk hanya dapat diunduh jika pembayaran sudah lunas.');
    //     }

    //     $pdf = Pdf::loadView('user.checkouts.pdf', compact('checkout'));

    //     return $pdf->download($checkout->order_code . '.pdf');
    // }


    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
