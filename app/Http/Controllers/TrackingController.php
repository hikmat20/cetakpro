<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

/** Lacak pesanan tanpa login: nomor pesanan + email pembeli. */
class TrackingController extends Controller
{
    public function __invoke(Request $request)
    {
        $number = strtoupper(trim((string) $request->query('no')));
        $email = mb_strtolower(trim((string) $request->query('email')));

        if ($number === '' && $email === '') {
            return $request->user()
                ? redirect()->route('orders.index')
                : view('tracking.form');
        }

        $order = $number !== '' && $email !== ''
            ? Order::where('number', $number)->whereHas('user', fn ($q) => $q->whereRaw('lower(email) = ?', [$email]))->with('items', 'logs')->first()
            : null;

        if (! $order) {
            return view('tracking.form', ['notFound' => true]);
        }

        return view('tracking.show', ['order' => $order]);
    }
}
