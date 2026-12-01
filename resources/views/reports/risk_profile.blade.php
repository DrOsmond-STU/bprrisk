@extends('reports.layout')
@section('content')
@php
  $cls = [1 => 'low', 2 => 'low_medium', 3 => 'medium', 4 => 'high', 5 => 'very_high'];
  $lvl = fn ($v) => $v ? '<span class="lv ' . $cls[$v] . '">' . $v . ' · ' . e($ratings['level'][$v]) . '</span>' : '—';
  $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
  $composite = $p->composite();
@endphp
<table>
  <tr><th style="width:24%">Posisi</th><td>{{ $p->semester === 1 ? 'Akhir Juni' : 'Akhir Desember' }} {{ $p->year }}</td><th style="width:18%">Status</th><td>{{ $p->status === 'final' ? 'Final · ' . $p->finalized_at?->format('d/m/Y') : 'Draf' }}</td></tr>
  <tr><th>Jenis bank</th><td>{{ config('manrisk.ojk.bank_types')[$p->bank_type] ?? $p->bank_type }}</td><th>Dasar penilaian</th><td>{{ $regulation['code'] }}</td></tr>
  <tr><th>Penyusun</th><td>{{ $p->assessor ?: ($p->creator?->name ?? '—') }}</td><th>Tanggal penilaian</th><td>{{ $p->assessed_at?->translatedFormat('d F Y') ?? '—' }}</td></tr>
  @if($p->status === 'final')
  <tr><th>Dibahas Direksi &amp; Dewan Komisaris</th><td>{{ $p->board_reviewed_at?->translatedFormat('d F Y') ?? 'Belum' }}</td><th>Disampaikan ke OJK</th><td>{{ $p->reported_at ? $p->reported_at->translatedFormat('d F Y') . ($p->report_ref ? ' · ' . $p->report_ref : '') : 'Belum' }}</td></tr>
  @if($p->board_review_note)<tr><th>Hasil pembahasan</th><td colspan="3" style="white-space:pre-line">{{ $p->board_review_note }}</td></tr>@endif
  @endif
</table>
<table class="kpis"><tr><td>Peringkat komposit<b>{!! $lvl($composite) !!}</b></td><td>Komposit hasil perhitungan<b style="font-size:12px">{!! $lvl($p->composite_rating) !!}</b></td><td>Jenis risiko dinilai<b>{{ $p->items->whereNotNull('level')->count() }} / {{ $p->items->count() }}</b></td></tr></table>
@if($p->composite_final && $p->composite_final !== $p->composite_rating && $p->composite_reason)
<p><b>Alasan penetapan peringkat komposit:</b> <span style="white-space:pre-line">{{ $p->composite_reason }}</span></p>
@endif

<h2>1. Ringkasan tingkat risiko per jenis risiko</h2>
<table><thead><tr><th>Jenis risiko</th><th>Risiko inheren</th><th>KPMR</th><th>Tingkat risiko</th><th class="num">Bobot</th></tr></thead><tbody>
@foreach($p->items as $it)
<tr><td><b>{{ $types[$it->risk_type]['label'] ?? $it->risk_type }}</b>@unless($it->mandatory)<br><span style="color:#526883">penerapan bertahap</span>@endunless</td>
  <td>{{ $it->inherent_rating ? $it->inherent_rating . ' · ' . $ratings['inherent'][$it->inherent_rating] : '—' }}</td>
  <td>{{ $it->kpmr_rating ? $it->kpmr_rating . ' · ' . $ratings['kpmr'][$it->kpmr_rating] : '—' }}</td>
  <td>{!! $lvl($it->level) !!}</td><td class="num">{{ rtrim(rtrim(number_format($it->weight, 2, ',', '.'), '0'), ',') }}</td></tr>
@endforeach
</tbody></table>

<h2>2. Analisis per jenis risiko</h2>
@foreach($p->items as $it)
@php $r = $it->register; @endphp
<table>
  <tr><th colspan="2">{{ $types[$it->risk_type]['code'] ?? '' }} · {{ $types[$it->risk_type]['label'] ?? $it->risk_type }} — tingkat risiko {!! $lvl($it->level) !!}</th></tr>
  @if($r)<tr><td colspan="2" style="color:#526883">Risk Register: {{ $r['risks'] }} risiko aktif, {{ $r['above_tolerance'] }} melampaui toleransi, skor residual tertinggi {{ $r['max_score'] ?: '—' }}@if($r['exposure']), eksposur residual {{ $rp($r['exposure']) }}@endif @if($r['incidents']); {{ $r['incidents'] }} insiden 6 bulan terakhir (kerugian {{ $rp($r['loss']) }})@endif.</td></tr>@endif
  <tr><td style="width:50%"><b>Risiko inheren{{ $it->inherent_rating ? ': ' . $it->inherent_rating . ' · ' . $ratings['inherent'][$it->inherent_rating] : '' }}</b><br><span style="white-space:pre-line">{{ $it->inherent_analysis ?: '—' }}</span></td>
      <td><b>KPMR{{ $it->kpmr_rating ? ': ' . $it->kpmr_rating . ' · ' . $ratings['kpmr'][$it->kpmr_rating] : '' }}</b><br><span style="white-space:pre-line">{{ $it->kpmr_analysis ?: '—' }}</span></td></tr>
</table>
@endforeach

<h2>3. Kesimpulan dan rencana tindak</h2>
<p style="white-space:pre-line">{{ $p->conclusion ?: '—' }}</p>

<h2>4. Matriks penetapan tingkat risiko</h2>
<table><thead><tr><th>Inheren \ KPMR</th>@foreach($ratings['kpmr'] as $k => $n)<th class="num">{{ $k }} · {{ $n }}</th>@endforeach</tr></thead><tbody>
@foreach($ratings['matrix'] as $i => $row)<tr><td>{{ $i }} · {{ $ratings['inherent'][$i] }}</td>@foreach($row as $v)<td class="num">{!! $lvl($v) !!}</td>@endforeach</tr>@endforeach
</tbody></table>
<p style="color:#526883;font-size:8.5px">Penilaian profil risiko sesuai {{ $regulation['code'] }} tentang {{ $regulation['title'] }} beserta surat edaran pelaksananya: penilaian atas risiko inheren dan kualitas penerapan manajemen risiko (pengawasan aktif Direksi dan Dewan Komisaris; kebijakan, prosedur, dan limit; proses identifikasi, pengukuran, pemantauan, dan pengendalian risiko serta sistem informasi; sistem pengendalian intern) untuk posisi akhir Juni dan akhir Desember. Peringkat komposit ditetapkan dengan mempertimbangkan signifikansi setiap jenis risiko. Matriks dan parameter mengikuti ketentuan yang berlaku.</p>

<table style="margin-top:18px"><tr><th style="width:33%;text-align:center">Disusun oleh<br>({{ $bank['risk_function'] ? \Illuminate\Support\Str::before($bank['risk_function'], ' (') : 'Fungsi Manajemen Risiko' }})</th><th style="width:33%;text-align:center">Disetujui oleh<br>(Direksi)</th><th style="text-align:center">Diketahui oleh<br>(Dewan Komisaris)</th></tr><tr><td style="height:60px"></td><td></td><td></td></tr></table>
@endsection
