<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Firm;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
  private function firmId(): int
  {
    $firmId = \App\Support\FirmContext::firmId();
    abort_unless($firmId, 403);
    return $firmId;
  }

  private function recalc(Invoice $invoice): void
  {
    $sum = InvoiceItem::query()->where('invoice_id', $invoice->id)->sum('line_total');
    $amount = (float)$sum;
    $vat = (float)$invoice->vat_rate;
    $tax = round($amount * $vat, 2);
    $total = round($amount + $tax, 2);
    $invoice->amount = $amount;
    $invoice->tax_amount = $tax;
    $invoice->total_amount = $total;
    $invoice->save();
  }

  private function nextInvoiceNumber(int $firmId, ?string $issuedOn): string
  {
    $year = $issuedOn ? CarbonImmutable::parse($issuedOn)->year : CarbonImmutable::now('UTC')->year;

    /** @var Firm $firm */
    $firm = Firm::query()->where('id', $firmId)->lockForUpdate()->firstOrFail();

    $resetYearly = (bool)($firm->invoice_yearly_reset ?? true);
    $lastYear = $firm->invoice_last_year;

    if ($resetYearly && $lastYear && (int)$lastYear !== (int)$year) {
      $firm->invoice_next_number = 1;
    }

    if (!$lastYear) {
      $firm->invoice_last_year = $year;
    } elseif ($resetYearly) {
      $firm->invoice_last_year = $year;
    }

    $prefix = $firm->invoice_prefix ?: 'INV';
    $pad = (int)($firm->invoice_pad ?? 5);
    $n = (int)($firm->invoice_next_number ?? 1);

    $number = sprintf('%s-%d-%s', $prefix, $year, str_pad((string)$n, $pad, '0', STR_PAD_LEFT));

    $firm->invoice_next_number = $n + 1;
    $firm->save();

    return $number;
  }

  public function index(Request $request)
  {
    $firmId = $this->firmId();
    $q = Invoice::query()->where('firm_id', $firmId);

    if ($request->filled('status')) {
      $q->where('status', $request->string('status'));
    }
    if ($request->filled('poa_id')) {
      $q->where('poa_id', (int)$request->input('poa_id'));
    }

    $rows = $q->orderByDesc('issued_on')->orderByDesc('id')->limit(300)->get();
    return response()->json($rows);
  }

  public function show(Request $request, Invoice $invoice)
  {
    $firmId = $this->firmId();
    abort_unless($invoice->firm_id === $firmId, 404);
    $items = InvoiceItem::query()->where('invoice_id', $invoice->id)->orderBy('id')->get();
    return response()->json(['invoice'=>$invoice,'items'=>$items]);
  }

  public function store(Request $request)
  {
    $firmId = $this->firmId();
    $data = $request->validate([
      'poa_id' => 'nullable|integer',
      'client_name' => 'nullable|string|max:200',
      'client_email' => 'nullable|email|max:255',
      'number' => 'nullable|string|max:80',
      'currency' => 'sometimes|string|size:3',
      'vat_rate' => 'sometimes|numeric|min:0|max:1',
      'status' => 'sometimes|string|max:40',
      'issued_on' => 'nullable|date',
      'due_on' => 'nullable|date',
      'notes' => 'nullable|string',
      'items' => 'nullable|array',
      'items.*.description' => 'required_with:items|string|max:255',
      'items.*.qty' => 'sometimes|numeric|min:0.01',
      'items.*.unit_price' => 'sometimes|numeric|min:0',
    ]);

    $inv = DB::transaction(function () use ($firmId, $data) {
      $issuedOn = $data['issued_on'] ?? null;
      $num = $data['number'] ?? null;
      if (!$num) {
        $num = $this->nextInvoiceNumber($firmId, $issuedOn);
      }

      $inv = Invoice::create([
        'firm_id' => $firmId,
        'poa_id' => $data['poa_id'] ?? null,
        'client_name' => $data['client_name'] ?? null,
        'client_email' => $data['client_email'] ?? null,
        'number' => $num,
        'currency' => $data['currency'] ?? 'EUR',
        'vat_rate' => isset($data['vat_rate']) ? (float)$data['vat_rate'] : 0,
        'status' => $data['status'] ?? 'issued',
        'issued_on' => isset($data['issued_on']) ? CarbonImmutable::parse($data['issued_on']) : null,
        'due_on' => isset($data['due_on']) ? CarbonImmutable::parse($data['due_on']) : null,
        'paid_on' => null,
        'amount' => 0,
        'tax_amount' => 0,
        'total_amount' => 0,
        'notes' => $data['notes'] ?? null,
      ]);

      $items = $data['items'] ?? [];
      foreach ($items as $it) {
        $qty = isset($it['qty']) ? (float)$it['qty'] : 1.0;
        $unit = isset($it['unit_price']) ? (float)$it['unit_price'] : 0.0;
        $line = round($qty * $unit, 2);
        InvoiceItem::create([
          'invoice_id' => $inv->id,
          'description' => $it['description'],
          'qty' => $qty,
          'unit_price' => $unit,
          'line_total' => $line,
        ]);
      }

      return $inv;
    });

    $this->recalc($inv);

    \App\Support\Audit::log($firmId, $request->user()->id, 'invoice.created', ['invoice_id'=>$inv->id]);

    return response()->json($inv, 201);
  }

  public function pdf(Request $request, Invoice $invoice)
  {
    $firmId = $this->firmId();
    abort_unless($invoice->firm_id === $firmId, 404);

    $items = InvoiceItem::query()->where('invoice_id', $invoice->id)->orderBy('id')->get();
    $firm = Firm::query()->where('id', $firmId)->first();
    $branding = \App\Support\FirmBranding::fromFirmId($firmId);

    $pdf = app('dompdf.wrapper');
    $pdf->loadView('pdfs.invoice', [
      'invoice' => $invoice,
      'items' => $items,
      'firm' => $firm,
      'branding' => $branding,
    ]);

    $filename = ($invoice->number ?: ('invoice-'.$invoice->id)) . '.pdf';
    return $pdf->download($filename);
  }

  public function update(Request $request, Invoice $invoice)
  {
    $firmId = $this->firmId();
    abort_unless($invoice->firm_id === $firmId, 404);

    $data = $request->validate([
      'client_name' => 'sometimes|nullable|string|max:200',
      'client_email' => 'sometimes|nullable|email|max:255',
      'number' => 'sometimes|nullable|string|max:80',
      'currency' => 'sometimes|string|size:3',
      'vat_rate' => 'sometimes|numeric|min:0|max:1',
      'status' => 'sometimes|string|max:40',
      'issued_on' => 'sometimes|nullable|date',
      'due_on' => 'sometimes|nullable|date',
      'paid_on' => 'sometimes|nullable|date',
      'notes' => 'sometimes|nullable|string',
      'items' => 'sometimes|array',
      'items.*.id' => 'sometimes|integer',
      'items.*.description' => 'required_with:items|string|max:255',
      'items.*.qty' => 'sometimes|numeric|min:0.01',
      'items.*.unit_price' => 'sometimes|numeric|min:0',
    ]);

    DB::transaction(function () use ($invoice, $data) {
      $up = $data;
      foreach (['issued_on','due_on','paid_on'] as $d) {
        if (array_key_exists($d, $up)) {
          $up[$d] = $up[$d] ? CarbonImmutable::parse($up[$d]) : null;
        }
      }
      unset($up['items']);
      $invoice->fill($up);
      $invoice->save();

      if (array_key_exists('items', $data)) {
        $seen = [];
        foreach ($data['items'] as $it) {
          $qty = isset($it['qty']) ? (float)$it['qty'] : 1.0;
          $unit = isset($it['unit_price']) ? (float)$it['unit_price'] : 0.0;
          $line = round($qty * $unit, 2);
          if (!empty($it['id'])) {
            $row = InvoiceItem::query()->where('invoice_id',$invoice->id)->where('id',(int)$it['id'])->first();
            if ($row) {
              $row->fill(['description'=>$it['description'],'qty'=>$qty,'unit_price'=>$unit,'line_total'=>$line]);
              $row->save();
              $seen[] = $row->id;
            }
          } else {
            $row = InvoiceItem::create([
              'invoice_id'=>$invoice->id,
              'description'=>$it['description'],
              'qty'=>$qty,
              'unit_price'=>$unit,
              'line_total'=>$line,
            ]);
            $seen[] = $row->id;
          }
        }
        InvoiceItem::query()->where('invoice_id',$invoice->id)->whereNotIn('id',$seen)->delete();
      }
    });

    $this->recalc($invoice->fresh());

    \App\Support\Audit::log($firmId, $request->user()->id, 'invoice.updated', ['invoice_id'=>$invoice->id]);
    return response()->json($invoice->fresh());
  }

  public function markPaid(Request $request, Invoice $invoice)
  {
    $firmId = $this->firmId();
    abort_unless($invoice->firm_id === $firmId, 404);
    $invoice->status = 'paid';
    $invoice->paid_on = CarbonImmutable::now('UTC')->toDateString();
    $invoice->save();

    \App\Models\Notification::create([
      'firm_id' => $firmId,
      'user_id' => $request->user()->id,
      'type' => 'invoice.paid',
      'title' => 'Invoice marked paid',
      'body' => ($invoice->number ?: ('Invoice #'.$invoice->id)),
      'severity' => 'info',
      'link_type' => 'invoice',
      'link_id' => $invoice->id,
    ]);

    \App\Support\Audit::log($firmId, $request->user()->id, 'invoice.paid', ['invoice_id'=>$invoice->id]);

    return response()->json(['ok'=>true]);
  }

  public function destroy(Request $request, Invoice $invoice)
  {
    $firmId = $this->firmId();
    abort_unless($invoice->firm_id === $firmId, 404);
    $invoice->delete();
    \App\Support\Audit::log($firmId, $request->user()->id, 'invoice.deleted', ['invoice_id'=>$invoice->id]);
    return response()->json(['ok'=>true]);
  }

  public function exportCsv(Request $request)
  {
    $firmId = $this->firmId();
    $rows = Invoice::query()->where('firm_id',$firmId)->orderByDesc('issued_on')->orderByDesc('id')->limit(2000)->get();

    $out = "number,status,issued_on,due_on,paid_on,currency,subtotal,tax,total,client_name,client_email\n";
    foreach ($rows as $r) {
      $out .= sprintf(
        "\"%s\",%s,%s,%s,%s,%s,%0.2f,%0.2f,%0.2f,\"%s\",\"%s\"\n",
        $r->number ?? '',
        $r->status,
        $r->issued_on ?? '',
        $r->due_on ?? '',
        $r->paid_on ?? '',
        $r->currency,
        (float)$r->amount,
        (float)$r->tax_amount,
        (float)$r->total_amount,
        str_replace('"','""', $r->client_name ?? ''),
        str_replace('"','""', $r->client_email ?? '')
      );
    }

    return response($out, 200, [
      'Content-Type' => 'text/csv; charset=utf-8',
      'Content-Disposition' => 'attachment; filename="invoices.csv"',
    ]);
  }
}
