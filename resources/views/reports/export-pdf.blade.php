@php
    use App\Support\ExcelSheetStyler;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #111827; }
        h1 { font-size: 14px; margin: 0 0 4px; }
        .subtitle { color: #6b7280; margin: 0 0 10px; }
        table { width: 100%; border-collapse: collapse; table-layout: auto; }
        thead { display: table-header-group; }
        th { background: #{{ ExcelSheetStyler::HEADER_COLOR }}; color: #ffffff; text-align: center; padding: 5px 4px; border: 1px solid #{{ ExcelSheetStyler::BORDER_COLOR }}; }
        td { padding: 4px; vertical-align: top; border: 1px solid #{{ ExcelSheetStyler::BORDER_COLOR }}; word-wrap: break-word; }
        tr { page-break-inside: avoid; }
        tbody tr:nth-child(even) td { background: #{{ ExcelSheetStyler::ZEBRA_COLOR }}; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p class="subtitle">{{ $subtitle }}</p>
    <table>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @foreach (array_values($row) as $value)
                        <td>{{ $value ?? '-' }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
