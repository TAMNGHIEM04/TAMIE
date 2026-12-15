<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Queries\BusinessReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class RevenueController extends Controller
{
    public function index(Request $request)
    {
        $datePresence = $request->hasAny(['from', 'to']) ? 'required' : 'sometimes';
        $data = $request->validate([
            'from' => [$datePresence, 'date_format:Y-m-d'],
            'to' => [$datePresence, 'date_format:Y-m-d', 'after_or_equal:from'],
            'group' => ['sometimes', 'required', 'in:day,month'],
        ], [
            'from.required' => 'Hãy chọn ngày bắt đầu.',
            'from.date_format' => 'Ngày bắt đầu không hợp lệ.',
            'to.required' => 'Hãy chọn ngày kết thúc.',
            'to.date_format' => 'Ngày kết thúc không hợp lệ.',
            'to.after_or_equal' => 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.',
            'group.required' => 'Hãy chọn cách nhóm theo ngày hoặc tháng.',
            'group.in' => 'Chỉ có thể nhóm theo ngày hoặc tháng.',
        ]);

        $today = CarbonImmutable::today(BusinessReport::TIMEZONE);
        $from = $data['from'] ?? $today->startOfMonth()->toDateString();
        $to = $data['to'] ?? $today->toDateString();
        $group = $data['group'] ?? 'day';
        $report = BusinessReport::build(
            CarbonImmutable::parse($from, BusinessReport::TIMEZONE),
            CarbonImmutable::parse($to, BusinessReport::TIMEZONE),
            $group,
        );

        return view('admin.revenue.index', [
            'from' => $from,
            'to' => $to,
            'group' => $group,
            'report' => $report,
        ]);
    }
}
