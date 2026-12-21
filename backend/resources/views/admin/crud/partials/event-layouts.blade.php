@php
    use Illuminate\Support\Facades\DB;
    $layouts = DB::table('tbl_meeting_layout')->where('fld_status', 1)->orderBy('fld_name')->get();
    $saved = isset($record->fld_id) ? DB::table('tbl_meeting_layout_detail')->where('fld_eventid', $record->fld_id)->get()->keyBy('fld_meetingid') : collect();
@endphp
@if($layouts->isNotEmpty())
<section class="card">
    <div class="card-header">
        <h2 class="card-title">Capacity per Layout</h2>
        <p class="text-xs text-slate-500">Leave both values at 0 for layouts that are not offered.</p>
    </div>
    <div class="card-body overflow-x-auto">
        <table class="table-modern">
            <thead><tr><th>Layout</th><th class="w-44">Base hall (persons)</th><th class="w-44">Ground hall (persons)</th></tr></thead>
            <tbody>
            @foreach($layouts as $l)
                @php $s = $saved[$l->fld_id] ?? null; @endphp
                <tr>
                    <td class="font-medium text-slate-700">{{ $l->fld_name }}</td>
                    <td><input type="number" min="0" name="layouts[{{ $l->fld_id }}][base]" value="{{ old("layouts.{$l->fld_id}.base", $s->fld_basevalue ?? 0) }}" class="input" aria-label="{{ $l->fld_name }} base hall"></td>
                    <td><input type="number" min="0" name="layouts[{{ $l->fld_id }}][ground]" value="{{ old("layouts.{$l->fld_id}.ground", $s->fld_ground ?? 0) }}" class="input" aria-label="{{ $l->fld_name }} ground hall"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif
