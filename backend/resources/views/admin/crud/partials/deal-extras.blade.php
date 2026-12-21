@php
    use Illuminate\Support\Facades\DB;
    $dealId = $record->fld_id ?? null;
    $taxes = DB::table('tbl_taxmaster')->where('fld_status', '1')->orderBy('fld_id')->get();
    $saved = $dealId ? DB::table('tbl_taxinfodeal')->where('fld_DealId', $dealId)->get()->keyBy('fld_TaxId') : collect();
    $policyTables = \App\Admin\Crud\Definitions\Hotel::DEAL_POLICY_TABLES;
@endphp

<section class="card">
    <div class="card-header">
        <h2 class="card-title">Taxes</h2>
        <p class="text-xs text-slate-500">Percentages are applied on the rack rate or the sale (deal) price; flat amounts are added per booking.</p>
    </div>
    <div class="card-body overflow-x-auto">
        <table class="table-modern">
            <thead><tr><th>Tax</th><th class="w-40">Percentage (%)</th><th class="w-40">Flat amount (INR)</th><th>Applied on</th></tr></thead>
            <tbody>
            @foreach($taxes as $tax)
                @php
                    $s = $saved[$tax->fld_id] ?? null;
                    $pct = old("taxes.{$tax->fld_id}.pct", $s->fld_Percentage ?? '');
                    $flat = old("taxes.{$tax->fld_id}.flat", $s->fld_FlatAmount ?? '');
                    $applied = (string) old("taxes.{$tax->fld_id}.applied", isset($s) && $s->fld_Applied === '1' ? '1' : '0');
                @endphp
                <tr>
                    <td class="font-medium text-slate-700">{{ $tax->fld_TaxName }}</td>
                    <td><input type="number" step="0.01" min="0" max="100" name="taxes[{{ $tax->fld_id }}][pct]" value="{{ $pct }}" class="input" aria-label="{{ $tax->fld_TaxName }} percentage"></td>
                    <td><input type="number" step="0.01" min="0" name="taxes[{{ $tax->fld_id }}][flat]" value="{{ $flat }}" class="input" aria-label="{{ $tax->fld_TaxName }} flat amount"></td>
                    <td>
                        <div class="flex gap-2">
                            @foreach(['0' => 'Rack rate', '1' => 'Sale price'] as $v => $l)
                                <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                    <input type="radio" name="taxes[{{ $tax->fld_id }}][applied]" value="{{ $v }}" @checked($applied === $v) class="text-brand-600"> {{ $l }}
                                </label>
                            @endforeach
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if($record)
            <p class="help mt-3">Current totals: rack {{ (float) $record->fld_tax_rack }}% · sale {{ (float) $record->fld_tax_sale }}% · flat ₹{{ (float) $record->fld_tax_flat }}. Changes are recorded in the tax history.</p>
        @endif
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h2 class="card-title">Policies &amp; Inclusions</h2>
        <p class="text-xs text-slate-500">One item per line.</p>
    </div>
    <div class="card-body grid grid-cols-1 lg:grid-cols-2 gap-5">
        @foreach($policyTables as $table => $label)
            @php
                $lines = old("policies.$table");
                if ($lines === null) {
                    $lines = $dealId ? DB::table($table)->where('fld_dealid', $dealId)->orderBy('fld_id')->pluck('fld_name')->implode("\n") : '';
                }
            @endphp
            <div>
                <label for="pol_{{ $table }}" class="label">{{ $label }}</label>
                <textarea id="pol_{{ $table }}" name="policies[{{ $table }}]" rows="4" class="input" placeholder="e.g. Welcome drink on arrival">{{ $lines }}</textarea>
            </div>
        @endforeach
    </div>
</section>
