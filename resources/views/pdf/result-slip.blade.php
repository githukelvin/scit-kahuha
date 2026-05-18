<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Result Slip — {{ $student->reg_no }}</title>
    <style>
        @page { margin: 14mm 16mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #1a1a1a; margin: 0; }

        .hdr {
            border: 2px solid #1a1a1a;
            padding: 10px 14px 12px 14px;
            text-align: center;
            margin-bottom: 14px;
        }
        .hdr .uni { font-size: 14px; font-weight: bold; letter-spacing: 1px; }
        .hdr .faculty { font-size: 11px; margin-top: 2px; color: #444; }
        .hdr .title {
            margin-top: 8px;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 2px;
            border-top: 1px solid #999;
            padding-top: 6px;
        }

        .bio {
            margin-bottom: 12px;
            padding: 8px 12px;
            border: 1px solid #bbb;
            background: #fafafa;
        }
        .bio strong { display: inline-block; width: 90px; }

        table.marks {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.marks th, table.marks td {
            border: 1px solid #999;
            padding: 5px 7px;
            text-align: left;
            vertical-align: middle;
        }
        table.marks th { background: #eaeaea; font-size: 10.5px; }
        table.marks td.num { text-align: right; font-variant-numeric: tabular-nums; }
        table.marks td.code { font-family: "DejaVu Sans Mono", monospace; font-size: 10px; }
        table.marks td.pending { color: #888; font-style: italic; }
        .badge {
            display: inline-block;
            padding: 1px 6px;
            border: 1px solid #999;
            border-radius: 3px;
            font-size: 9px;
            text-transform: uppercase;
        }

        .totals {
            margin-top: 4px;
            padding: 10px 14px;
            border: 1px solid #bbb;
            background: #f9f9f9;
        }
        .totals table { width: 100%; border-collapse: collapse; }
        .totals td { padding: 3px 8px; border: none; }
        .totals .label { color: #555; }
        .totals .val { font-weight: bold; }

        .footer {
            margin-top: 18px;
            text-align: center;
            font-size: 8.5px;
            color: #777;
            border-top: 1px solid #ddd;
            padding-top: 6px;
        }
    </style>
</head>
<body>

<div class="hdr">
    <div class="uni">TECHNICAL UNIVERSITY OF KENYA</div>
    <div class="faculty">Faculty of Applied Sciences and Technology &middot; School of Computing &amp; Information Technology</div>
    <div class="title">PROVISIONAL STUDENT RESULT SLIP</div>
</div>

<div class="bio">
    <div><strong>Name:</strong> {{ $student->user->name }}</div>
    <div><strong>Reg No:</strong> {{ $student->reg_no }}</div>
    <div><strong>Programme:</strong> {{ $student->programme->code }} &mdash; {{ $student->programme->name }}</div>
    <div><strong>Semester:</strong> {{ $semester->name }} &middot; {{ $semester->academic_year }}</div>
</div>

<table class="marks">
    <thead>
    <tr>
        <th style="width: 14%;">Code</th>
        <th>Unit</th>
        <th style="width: 6%;" class="num">CH</th>
        <th style="width: 10%;" class="num">Total</th>
        <th style="width: 7%;">Grade</th>
        <th style="width: 8%;" class="num">CP</th>
        <th style="width: 11%;">Status</th>
    </tr>
    </thead>
    <tbody>
    @forelse ($rows as $r)
        <tr>
            <td class="code">{{ $r['unit_code'] }}</td>
            <td>{{ $r['unit_name'] }}</td>
            <td class="num">{{ $r['credit_hours'] }}</td>
            @if ($r['pending'])
                <td class="num pending">—</td>
                <td class="pending">—</td>
                <td class="num pending">—</td>
            @else
                <td class="num">{{ number_format((float) $r['total_score'], 2) }}</td>
                <td>{{ $r['grade'] }}</td>
                <td class="num">{{ number_format((float) $r['credit_points'], 2) }}</td>
            @endif
            <td><span class="badge">{{ $r['status'] }}</span></td>
        </tr>
    @empty
        <tr><td colspan="7" style="text-align: center; padding: 20px; color: #888;">No enrolled units for this semester.</td></tr>
    @endforelse
    </tbody>
</table>

<div class="totals">
    <table>
        <tr>
            <td><span class="label">Total credit hours:</span> <span class="val">{{ $totals['credit_hours'] }}</span></td>
            <td><span class="label">Semester GPA:</span> <span class="val">{{ $totals['gpa'] !== null ? number_format($totals['gpa'], 2) : '—' }}</span></td>
            <td><span class="label">Classification:</span> <span class="val">{{ $totals['classification'] ?? '—' }}</span></td>
        </tr>
        <tr>
            <td><span class="label">Total credit points:</span> <span class="val">{{ number_format((float) $totals['credit_points'], 2) }}</span></td>
            <td><span class="label">Cumulative GPA:</span> <span class="val">{{ $cumulative_gpa !== null ? number_format($cumulative_gpa, 2) : '—' }}</span></td>
            <td><span class="label">Generated:</span> <span class="val">{{ now()->format('Y-m-d') }}</span></td>
        </tr>
    </table>
</div>

<div class="footer">
    This is a provisional result slip — not an official transcript.
    Discrepancies should be raised via the SCIT RMS complaints module within 14 days of publication.
</div>

</body>
</html>
