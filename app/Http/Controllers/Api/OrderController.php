<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    // Menampilkan dan mencari riwayat transaksi
    public function index(Request $request)
    {
        $search = $request->query('search');

        $orders = Order::with('orderItems.product')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('customer_name', 'like', "%{$search}%")
                      ->orWhere('id', $search);
                });
            })
            ->latest()
            ->get();

        return OrderResource::collection($orders)
            ->additional([
                'success' => true,
                'message' => 'Daftar transaksi berhasil diambil.',
            ]);
    }

    // Menambahkan transaksi
    public function store(StoreOrderRequest $request)
    {
        try {
            $order = DB::transaction(function () use ($request) {
                $data = $request->validated();

                $order = Order::create([
                    'customer_name' => $data['customer_name'],
                    'payment_method' => $data['payment_method'],
                    'total_amount' => 0,
                ]);

                $total = 0;

                foreach ($data['items'] as $item) {
                    $product = Product::where(
                        'id',
                        $item['product_id']
                    )->lockForUpdate()->first();

                    if (!$product || $product->stock < $item['quantity']) {
                        throw new \RuntimeException(
                            'Stok produk ' .
                            ($product->name ?? 'tidak ditemukan') .
                            ' tidak mencukupi.'
                        );
                    }

                    $subtotal = $product->price * $item['quantity'];

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'quantity' => $item['quantity'],
                        'price_at_purchase' => $product->price,
                    ]);

                    $product->decrement('stock', $item['quantity']);

                    $total += $subtotal;
                }

                $order->update([
                    'total_amount' => $total,
                ]);

                return $order->load('orderItems.product');
            });

            return (new OrderResource($order))
                ->additional([
                    'success' => true,
                    'message' => 'Pesanan berhasil dibuat.',
                ])
                ->response()
                ->setStatusCode(201);

        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => null,
            ], 400);
        }
    }

    // Menampilkan detail transaksi berdasarkan ID
    public function show($id)
    {
        $order = Order::with('orderItems.product')->findOrFail($id);

        return new OrderResource($order);
    }
}