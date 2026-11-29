<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

/**
 * Reports: Owner, Manager ("view reports"). Every report can be downloaded as CSV (?export=csv).
 */
class ReportController extends Controller
{
    public function __construct(protected ReportService $reports) {}

    /** Sales overview: summary, day-wise, order types, peak hours. */
    public function sales(Request $request): View|StreamedResponse
    {
        Gate::authorize('view-reports');
        [$from, $to, $preset] = $this->range($request);

        $invoices = $this->reports->invoices($from, $to);
        $payments = $this->reports->payments($from, $to);
        $daily = $this->reports->daily($invoices, $payments, $from, $to);

        if ($request->input('export') === 'csv') {
            return $this->csv("sales_{$from->toDateString()}_{$to->toDateString()}.csv",
                ['Date', 'Bills', 'Taxable', 'GST', 'Discount', 'Net sales', 'Collected'],
                $daily->map(fn ($d) => [$d['date']->toDateString(), $d['bills'], $d['taxable'], $d['gst'], $d['discount'], $d['net'], $d['collected']]));
        }

        return view('reports.sales', [
            'from' => $from, 'to' => $to, 'preset' => $preset,
            'summary' => $this->reports->summary($invoices, $payments, $from, $to),
            'daily' => $daily,
            'types' => $this->reports->orderTypes($invoices),
            'hourly' => $this->reports->hourly($invoices),
        ]);
    }

    /** Month-wise totals for a financial year. */
    public function monthly(Request $request): View|StreamedResponse
    {
        Gate::authorize('view-reports');

        $current = $this->reports->fyStartYear(CarbonImmutable::today());
        $fy = min($current, max($current - 10, (int) $request->input('fy', $current)));
        $months = $this->reports->monthly($fy);
        $label = 'FY '.$fy.'-'.substr((string) ($fy + 1), -2);

        if ($request->input('export') === 'csv') {
            return $this->csv("monthly_sales_FY{$fy}.csv",
                ['Month', 'Bills', 'Taxable', 'GST', 'Net sales', 'Collected', 'Average bill'],
                $months->map(fn ($m) => [$m['month']->format('M Y'), $m['bills'], $m['taxable'], $m['gst'], $m['net'], $m['collected'], $m['average']]));
        }

        return view('reports.monthly', [
            'fy' => $fy,
            'label' => $label,
            'years' => range($current, $current - 3),
            'months' => $months,
        ]);
    }

    /** Top selling items + category-wise sales. */
    public function items(Request $request): View|StreamedResponse
    {
        Gate::authorize('view-reports');
        [$from, $to, $preset] = $this->range($request);

        $sort = $request->input('sort') === 'qty' ? 'qty' : 'amount';
        $items = $this->reports->items($from, $to)->sortByDesc($sort)->values();

        if ($request->input('export') === 'csv') {
            return $this->csv("item_sales_{$from->toDateString()}_{$to->toDateString()}.csv",
                ['Rank', 'Item', 'Category', 'Type', 'Quantity', 'Amount'],
                $items->map(fn ($i, $k) => [$k + 1, $i->item_name, $i->category, $i->food_type, $i->qty, $i->amount]));
        }

        return view('reports.items', [
            'from' => $from, 'to' => $to, 'preset' => $preset,
            'items' => $items,
            'sort' => $sort,
            'categories' => $this->reports->categories($items),
            'total' => round($items->sum('amount'), 2),
        ]);
    }

    /** Payment method summary (cash / UPI / card) + day-wise. */
    public function payments(Request $request): View|StreamedResponse
    {
        Gate::authorize('view-reports');
        [$from, $to, $preset] = $this->range($request);

        $data = $this->reports->paymentSummary($this->reports->payments($from, $to), $from, $to);

        if ($request->input('export') === 'csv') {
            $methods = $data['methods']->pluck('method');

            return $this->csv("payments_{$from->toDateString()}_{$to->toDateString()}.csv",
                ['Date', ...$methods->map->label()->all(), 'Total'],
                $data['days']->map(fn ($d) => [$d['date']->toDateString(), ...$methods->map(fn ($m) => $d[$m->value])->all(), $d['total']]));
        }

        return view('reports.payments', ['from' => $from, 'to' => $to, 'preset' => $preset] + $data);
    }

    /** GST summary by rate + B2B bills. */
    public function gst(Request $request): View|StreamedResponse
    {
        Gate::authorize('view-reports');
        [$from, $to, $preset] = $this->range($request);

        $invoices = $this->reports->invoices($from, $to);
        $gst = $this->reports->gst($invoices);

        if ($request->input('export') === 'csv') {
            return $this->csv("gst_bills_{$from->toDateString()}_{$to->toDateString()}.csv",
                ['Invoice no', 'Date', 'Customer', 'Customer GSTIN', 'Taxable', 'CGST rate', 'CGST', 'SGST rate', 'SGST', 'Round off', 'Total', 'Status'],
                $invoices->sortBy('id')->map(fn ($i) => [
                    $i->invoice_number, $i->created_at->format('d-m-Y'), $i->customer_name, $i->customer_gstin,
                    $i->taxable_amount, $i->cgst_rate, $i->cgst_amount, $i->sgst_rate, $i->sgst_amount, $i->round_off, $i->grand_total, $i->status->value,
                ]));
        }

        return view('reports.gst', [
            'from' => $from, 'to' => $to, 'preset' => $preset,
            'rates' => $gst['rates'],
            'b2b' => $gst['b2b'],
            'summary' => $this->reports->summary($invoices, collect(), $from, $to),
        ]);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string} */
    protected function range(Request $request): array
    {
        return $this->reports->range($request->input('preset'), $request->input('from'), $request->input('to'));
    }

    protected function csv(string $name, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₹ and Hindi names correctly
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v, $row));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
