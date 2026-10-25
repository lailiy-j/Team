<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Show admin dashboard.
     */
    public function index()
    {
        $todayDate = Carbon::now()->locale('id')->isoFormat('dddd, D MMM Y');

        $metrics = [
            'orders_today' => 18,
            'orders_today_web' => 12,
            'orders_today_bot' => 6,
            'pending_verification' => 4,
            'ready_for_pickup' => 6,
            'revenue_today' => 'Rp1,24 jt',
            'revenue_orders_count' => 14,
        ];

        $chartData = [
            ['day' => 'Rab', 'web' => 13, 'chatbot' => 7, 'total' => 20],
            ['day' => 'Kam', 'web' => 10, 'chatbot' => 6, 'total' => 16],
            ['day' => 'Jum', 'web' => 15, 'chatbot' => 9, 'total' => 24],
            ['day' => 'Sab', 'web' => 18, 'chatbot' => 11, 'total' => 29],
            ['day' => 'Min', 'web' => 9,  'chatbot' => 4, 'total' => 13],
            ['day' => 'Sen', 'web' => 13, 'chatbot' => 7, 'total' => 20],
            ['day' => 'Sel', 'web' => 12, 'chatbot' => 6, 'total' => 18],
        ];

        $recentOrders = [
            [
                'order_id' => 'AM-241020-0187',
                'customer' => 'Ainun Rara',
                'source' => 'Web + Cetak',
                'total' => 'Rp80.600',
                'status' => 'Diproses',
                'status_type' => 'process',
                'time' => '00:42',
            ],
            [
                'order_id' => 'AM-241020-0186',
                'customer' => 'Dimas P.',
                'source' => 'Chatbot',
                'total' => 'Rp23.500',
                'status' => 'Menunggu Verifikasi',
                'status_type' => 'pending',
                'time' => '00:31',
            ],
            [
                'order_id' => 'AM-241019-0185',
                'customer' => 'Siti N.',
                'source' => 'Web',
                'total' => 'Rp52.000',
                'status' => 'Siap Diambil',
                'status_type' => 'ready',
                'time' => 'Kemarin',
            ],
            [
                'order_id' => 'AM-241019-0184',
                'customer' => 'Rizky A.',
                'source' => 'Chatbot + Cetak',
                'total' => 'Rp31.000',
                'status' => 'Menunggu Verifikasi',
                'status_type' => 'pending',
                'time' => 'Kemarin',
            ],
            [
                'order_id' => 'AM-241019-0183',
                'customer' => 'Laila F.',
                'source' => 'Web',
                'total' => 'Rp14.000',
                'status' => 'Diproses',
                'status_type' => 'process',
                'time' => 'Kemarin',
            ],
        ];

        return view('admin.dashboard', compact('todayDate', 'metrics', 'chartData', 'recentOrders'));
    }
}
