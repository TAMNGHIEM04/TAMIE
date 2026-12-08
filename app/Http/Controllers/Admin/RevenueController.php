<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RevenueController extends Controller
{
    public function index(Request $request)
    {
        $report = null;
        $from = '';
        $to = '';

        if ($request->hasAny(['from', 'to'])) {
            $data = $request->validate([
                'from' => ['required', 'date_format:Y-m-d'],
                'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            ], [
                'from.required' => 'Hãy chọn ngày bắt đầu.',
                'from.date_format' => 'Ngày bắt đầu không hợp lệ.',
                'to.required' => 'Hãy chọn ngày kết thúc.',
                'to.date_format' => 'Ngày kết thúc không hợp lệ.',
                'to.after_or_equal' => 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.',
            ]);

            $from = $data['from'];
            $to = $data['to'];

            $reportTimezone = 'Asia/Ho_Chi_Minh';
            $appTimezone = config('app.timezone');

            $start = CarbonImmutable::parse($from, $reportTimezone)
                ->startOfDay()
                ->setTimezone($appTimezone);

            $endExclusive = CarbonImmutable::parse($to, $reportTimezone)
                ->addDay()
                ->startOfDay()
                ->setTimezone($appTimezone);

            $report = DB::table('orders')
                ->where('status', 'completed')
                ->where('completed_at', '>=', $start->toDateTimeString())
                ->where('completed_at', '<', $endExclusive->toDateTimeString())
                ->selectRaw('COUNT(*) AS order_count, COALESCE(SUM(total_amount), 0) AS revenue')
                ->first();
        }

        return view('admin.revenue.index', [
            'from' => $from,
            'to' => $to,
            'report' => $report,
        ]);
    }
}