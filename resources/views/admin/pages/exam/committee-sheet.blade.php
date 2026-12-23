<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>كشف لجنة — {{ $committee->name }}</title>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        body { margin: 0; padding: 24px; font-family: 'Noto Kufi Arabic', sans-serif; color: #000; }
        h2 { text-align: center; margin: 0 0 4px; }
        h3 { margin: 20px 0 8px; font-size: 15px; }
        .meta { text-align: center; margin-bottom: 16px; font-size: 14px; }
        .meta span { margin: 0 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 6px 8px; font-size: 13px; text-align: right; }
        th { background: #f2f2f2; }
        .footer { margin-top: 12px; font-size: 11px; color: #555; text-align: left; }
        .print-btn { position: fixed; top: 8px; left: 8px; padding: 8px 16px; cursor: pointer; }
        @media print { .print-btn { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">طباعة</button>

    <h2>{{ $committee->name }}</h2>
    <div class="meta">
        <span>السنة: {{ $committee->year?->year }}</span>
        <span>الترم: {{ $committee->semester->label() }}</span>
        <span>المكان: <b>{{ $committee->venue?->name }}</b></span>
        <span>عدد الطلاب: {{ $members->count() }}</span>
    </div>

    <h3>جدول امتحانات اللجنة</h3>
    <table>
        <thead>
            <tr>
                <th>المادة</th>
                <th>النوع</th>
                <th>اليوم</th>
                <th>التاريخ</th>
                <th>الميعاد</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sessions as $session)
                <tr>
                    <td>{{ $session->course->name }}</td>
                    <td>{{ $session->type->label() }}</td>
                    <td>{{ $session->exam_date->locale('ar')->isoFormat('dddd') }}</td>
                    <td>{{ $session->exam_date->format('Y-m-d') }}</td>
                    <td>{{ $session->timeRangeLabel() }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center">لا توجد مواعيد.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>طلاب اللجنة</h3>
    <table>
        <thead>
            <tr>
                <th>م</th>
                <th>رقم الجلوس</th>
                <th>كود الطالب</th>
                <th>الاسم</th>
                <th>الشعبة</th>
            </tr>
        </thead>
        <tbody>
            @foreach($members as $index => $member)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $member->seat_number }}</td>
                    <td>{{ $member->student?->username }}</td>
                    <td>{{ $member->student?->name }}</td>
                    <td>{{ $member->student?->department?->name ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">آخر تحديث: {{ $committee->updated_at?->format('Y-m-d H:i') }}</div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 300);
        });
    </script>
</body>
</html>
