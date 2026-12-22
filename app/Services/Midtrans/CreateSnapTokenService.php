<?php

namespace App\Services\Midtrans;

use App\Models\Checkout;
use Midtrans\Snap;


class CreateSnapTokenService extends Midtrans
{

    public function __construct(protected Checkout $checkout)
    {
        parent::__construct();
    }

    public function getSnapToken()
    {
        $this->checkout->loadMissing(['checkoutBooks', 'checkoutBooks.book', 'user']);
        $params = [
            'transaction_details' => [
                'order_id' => $this->checkout->order_code,
                // metode pembayaran 
                'gross_amount' => $this->checkout->total_price,
            ],
            // data item yang di beli di loop (map) sesuai dengan checkoutBooks
            'item_details' => $this->checkout->checkoutBooks->map(
                fn($row) =>
                [
                    'id' => $row->book_id,
                    'price' => $row->price,
                    'quantity' => 1,
                    'name' => $row->book->title, // ambil checkout dari checkoutBooks.book
                ],
            ),
            'customer_details' => [
                'first_name' => $this->checkout->user->name,
                'email' => $this->checkout->user->email,
            ]
        ];

        $snapToken = Snap::getSnapToken($params);

        return $snapToken;
    }
}
