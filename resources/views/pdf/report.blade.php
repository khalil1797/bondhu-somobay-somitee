<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h2 { color: #0f766e; margin: 0 0 4px; }
        .meta { color: #64748b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .totals { margin-top: 12px; padding: 8px; background: #f8fafc; border: 1px solid #cbd5e1; }
    </style>
</head>
<body>
    <h2>{{ $samityName }}</h2>
    <div><strong>{{ $report['title'] }}</strong></div>
    <div class="meta">Generated on {{ $generatedAt }} (Asia/Dhaka)</div>

    <table>
        <thead>
            <tr>
                @foreach($report['columns'] as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($report['rows'] as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($report['columns']) }}">No records found.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if(!empty($report['totals']))
        <div class="totals">
            @foreach($report['totals'] as $label => $val)
                <strong>{{ $label }}:</strong> {{ $val }} &nbsp;&nbsp;&nbsp;
            @endforeach
        </div>
    @endif
</body>
</html>
