@php($cgpaTone = $stats['cgpa'] >= 3 ? 'success' : ($stats['cgpa'] >= 2 ? 'warning' : 'danger'))
<div class="row g-4">
    <div class="col-md-6">
        <div class="d-flex justify-content-between mb-2">
            <span class="fw-semibold">المعدل التراكمي (CGPA)</span>
            <span class="badge bg-label-{{ $cgpaTone }} rounded-pill">{{ $stats['cgpa'] }} / 4.0</span>
        </div>
        <div class="progress" style="height: 12px">
            <div class="progress-bar bg-{{ $cgpaTone }}" role="progressbar" style="width: {{ min(($stats['cgpa'] / 4.0) * 100, 100) }}%" aria-valuenow="{{ $stats['cgpa'] }}" aria-valuemin="0" aria-valuemax="4"></div>
        </div>
        <div class="d-flex justify-content-between mt-1 small text-muted">
            <span>0.0</span><span>حد الإنذار: {{ $warningThreshold }}</span><span>4.0</span>
        </div>
    </div>
    <div class="col-md-6">
        <div class="d-flex justify-content-between mb-2">
            <span class="fw-semibold">الساعات المكتسبة</span>
            <span class="badge bg-label-primary rounded-pill">{{ $stats['earned_hours'] }} / {{ $requiredHours }} ساعة</span>
        </div>
        <div class="progress" style="height: 12px">
            <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $requiredHours > 0 ? min(($stats['earned_hours'] / $requiredHours) * 100, 100) : 0 }}%" aria-valuenow="{{ $stats['earned_hours'] }}" aria-valuemin="0" aria-valuemax="{{ $requiredHours }}"></div>
        </div>
        <div class="d-flex justify-content-between mt-1 small text-muted">
            <span>0</span><span>متبقي: {{ max($requiredHours - $stats['earned_hours'], 0) }} ساعة</span><span>{{ $requiredHours }}</span>
        </div>
    </div>
</div>
