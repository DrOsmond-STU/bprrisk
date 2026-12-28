@extends('reports.layout')
@section('content')
{{-- tabel dipecah per 25 baris: DomPDF boros memori pada satu tabel yang melintasi banyak halaman --}}
@foreach($risks->chunk(25) as $chunk)
<table><thead><tr><th>Kode</th><th>Risiko</th><th>Unit / Pemilik</th><th>Kategori</th><th>Pernyataan (penyebab → peristiwa → dampak)</th><th class="num">Inh</th><th class="num">Res</th><th>Level</th><th>Evaluasi</th><th class="num">Tgt</th><th>Treatment</th><th>Status</th></tr></thead><tbody>
@foreach($chunk as $r)
<tr><td>{{ $r->code }}</td><td><b>{{ $r->name }}</b>@if($r->map_area)<br><span style="font-size:7.5pt;color:#555">{{ $r->map_area }} · {{ config('manrisk.risk_map.areas')[$r->map_area] ?? '' }}@if($r->activity_group) › {{ $r->activity_group }}@endif @if($r->event_type)<br>{{ config('manrisk.risk_map.event_types')[$r->event_type] ?? '' }}@endif</span>@endif</td><td>{{ $r->unit?->name }}<br>{{ $r->owner?->name }}</td><td>{{ $r->category?->name }}</td><td>{{ $r->statement() }}</td><td class="num">{{ $r->inherent_score }}</td><td class="num"><b>{{ $r->residual_score }}</b></td><td><span class="lv {{ $r->residual_level }}">{{ \App\Support\Scoring::levelLabel($r->residual_level) }}</span></td><td>{{ \App\Support\Scoring::EVALUATIONS[$r->evaluation] ?? $r->evaluation }}</td><td class="num">{{ $r->target_score }}</td><td>{{ config('manrisk.treatments')[$r->treatment] ?? $r->treatment }}</td><td>{{ config('manrisk.risk_statuses')[$r->status] ?? $r->status }}</td></tr>
@endforeach
</tbody></table>
@endforeach
<p class="meta">{{ $risks->count() }} risiko.</p>
@if(!empty($offices))
<h2>Rekap per kantor (konsolidasi grup)</h2>
@include('reports._offices')
@endif
@endsection
