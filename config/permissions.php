<?php

return [
    'dashboard' => [
        'label' => 'الصفحة الرئيسية',
        'actions' => ['view' => 'عرض'],
    ],
    'settings' => [
        'label' => 'الإعدادات',
        'actions' => ['view' => 'عرض', 'edit' => 'تعديل'],
    ],
    'departments' => [
        'label' => 'التخصصات',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'sections' => [
        'label' => 'الشعب',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'levels' => [
        'label' => 'الفرق الدراسية',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'courses' => [
        'label' => 'المواد الدراسية',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'grades' => [
        'label' => 'التقييمات',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'course_registration_settings' => [
        'label' => 'إعدادات تسجيل المواد',
        'actions' => ['view' => 'عرض', 'edit' => 'تعديل'],
    ],
    'course_registrations' => [
        'label' => 'تسجيل المواد الدراسية',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء'],
    ],
    'results' => [
        'label' => 'النتائج',
        'actions' => [
            'upload' => 'رفع النتيجة',
            'edit' => 'تعديل نتيجة طالب',
            'history' => 'سجل تعديلات النتائج',
            'publish' => 'إعلان النتيجة',
            'notes' => 'ملاحظات الطلاب',
            'sheets' => 'طباعة كشوف الدرجات',
            'signatures' => 'إعدادات التوقيعات',
            'reports' => 'تقارير النتائج',
        ],
    ],
    'term_closures' => [
        'label' => 'إجراءات نهاية الترم',
        'actions' => ['view' => 'عرض ومحاكاة', 'execute' => 'تنفيذ', 'revert' => 'تراجع', 'settings' => 'إعدادات الترقية والإنذارات'],
    ],
    'certificate_types' => [
        'label' => 'الشهادات',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'countries' => [
        'label' => 'الدول',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'cities' => [
        'label' => 'المدن',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'nationalities' => [
        'label' => 'الجنسيات',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'academic_advisors' => [
        'label' => 'المرشدين الأكاديميين',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'military_education' => [
        'label' => 'دورات التربية العسكرية',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'students' => [
        'label' => 'شئون الطلبه',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'student_activities' => [
        'label' => 'سجل حركات الطلاب',
        'actions' => ['view' => 'عرض'],
    ],
    'student_withdrawals' => [
        'label' => 'سحب الملفات',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'confirm_refund' => 'تأكيد صرف المستحقات'],
    ],
    'student_excuses' => [
        'label' => 'أعذار الطلاب ووقف القيد',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'delete' => 'حذف'],
    ],
    'student_warnings' => [
        'label' => 'تنبيه الطلاب',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'delete' => 'حذف'],
    ],
    'finance' => [
        'label' => 'المالية',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'discounts' => [
        'label' => 'خصومات الطلاب',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'revoke' => 'إلغاء'],
    ],
    'registration_fees' => [
        'label' => 'مصاريف التسجيل',
        'actions' => ['view' => 'عرض', 'edit' => 'تعديل'],
    ],
    'additional_fees' => [
        'label' => 'المصاريف الإضافية',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'years' => [
        'label' => 'السنوات الدراسية',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'users' => [
        'label' => 'المستخدمين',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'transfer_equivalency' => [
        'label' => 'معادلة المحولين',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'delete' => 'حذف'],
    ],
    'student_transfers' => [
        'label' => 'تحويل التخصص',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'approve' => 'موافقة', 'reject' => 'رفض'],
    ],
    'venues' => [
        'label' => 'الأماكن والمدرجات',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'lecture_schedules' => [
        'label' => 'جدول المحاضرات',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'exam_schedules' => [
        'label' => 'جدول الامتحانات',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف', 'publish' => 'نشر'],
    ],
    'reports' => [
        'label' => 'التقارير',
        'actions' => [
            'enlistment' => 'سجل التجنيد',
            'enlistment_edit' => 'تعديل بيانات التجنيد',
            'study_record' => 'السجل الدراسي',
            'registered_courses' => 'كشوف المسجلين والمسددين بالمواد',
            'unregistered' => 'الطلاب غير المسجلين',
            'seat_numbers' => 'كشف أرقام الجلوس',
            'warnings' => 'الطلاب الحاصلين على إنذارات',
            'grade_sheets' => 'كشوف الدرجات',
            'grade_distribution' => 'توزيع التقديرات',
            'top_students' => 'ترتيب الطلاب بالمعدل',
            'pending_results' => 'متابعة رفع النتائج',
            'course_enrollment' => 'أعداد المسجلين بالمواد',
            'daily_collections' => 'تحليل المتحصلات اليومي',
            'venue_stats' => 'إحصائيات القاعات',
            'export' => 'تصدير وطباعة التقارير',
        ],
    ],
    'chairman_reports' => [
        'label' => 'تقارير رئيس مجلس الإدارة (Chairman)',
        'actions' => [
            'students_stats' => 'إحصائيات أعداد الطلاب',
            'registration_stats' => 'إحصائيات التسجيل والساعات',
            'fees_stats' => 'إحصائيات المصاريف والمحافظ',
            'finance_report' => 'تقرير المتحصلات المالية',
            'export' => 'تصدير وطباعة التقارير',
        ],
    ],
];
