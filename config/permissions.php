<?php

/*
|--------------------------------------------------------------------------
| Permission catalog
|--------------------------------------------------------------------------
|
| Every permission in the admin panel is declared here, then created with
| `php artisan permissions:sync` (run it on every deploy).
|
| actions: page access and buttons. "key => label", or
|          "key => ['label' => ..., 'default_from' => 'module.action']" so the
|          new permission is granted to whoever holds the source when it ships.
| columns: table columns, named "{module}.column.{key}". They are granted by
|          default to holders of "{module}.view" (override with
|          "columns_default_from" on the module or "default_from" per column).
|
*/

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
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'delete' => 'حذف'],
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
    'instructors' => [
        'label' => 'أعضاء هيئة التدريس',
        'actions' => [
            'view' => 'عرض',
            'create' => 'إنشاء',
            'edit' => 'تعديل',
            'delete' => 'حذف',
            'assign_courses' => ['label' => 'توزيع المواد على الدكاترة', 'default_from' => 'instructors.edit'],
        ],
    ],
    'learning_platform' => [
        'label' => 'المنصة التعليمية',
        'actions' => [
            'view' => 'متابعة المحتوى والامتحانات',
            'manage_downloads' => 'التحكم في السماح بتحميل الملفات',
            'delete_materials' => 'حذف محتوى المواد',
            'manage_exams' => 'إدارة محاولات الامتحانات (إعادة فتح)',
        ],
    ],
    'student_notifications' => [
        'label' => 'إشعارات الطلاب',
        'actions' => [
            'view' => ['label' => 'عرض الإعلانات المرسلة', 'default_from' => 'learning_platform.view'],
            'send' => 'إرسال إشعار للطلاب',
        ],
    ],
    'surveys' => [
        'label' => 'استبيانات المواد',
        'actions' => ['view' => 'عرض والنتائج', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    'military_education' => [
        'label' => 'دورات التربية العسكرية',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'edit' => 'تعديل', 'delete' => 'حذف'],
    ],
    /*
    |----------------------------------------------------------------------
    | شئون الطلبه
    |----------------------------------------------------------------------
    */
    'students' => [
        'menu' => 'شئون الطلبه',
        'label' => 'قائمة الطلاب',
        'actions' => [
            'view' => 'عرض قائمة الطلاب',
            'create' => 'إضافة طالب',
            'edit' => 'تعديل بيانات طالب',
            'delete' => 'حذف طالب',
            'filter' => ['label' => 'استخدام التصفية المتقدمة', 'default_from' => 'students.view'],
            'choose_columns' => ['label' => 'اختيار الأعمدة الظاهرة', 'default_from' => 'students.view'],
            'bulk_update' => ['label' => 'تعديل بشيت Excel', 'default_from' => 'students.edit'],
            'toggle_is_foreign' => ['label' => 'تغيير "طالب وافد" من الجدول', 'default_from' => 'students.edit'],
            'toggle_military' => ['label' => 'تغيير "التربية العسكرية" من الجدول', 'default_from' => 'students.edit'],
        ],
        'columns' => [
            'name' => 'الطالب',
            'username' => 'كود المستخدم',
            'national_id' => 'الرقم القومي',
            'score' => 'المجموع',
            'status' => 'الحالة',
            'email' => 'البريد الإلكتروني',
            'phone' => 'رقم الهاتف',
            'gender' => 'الجنس',
            'level' => 'الفرقة',
            'section' => 'الشعبة',
            'academic_advisor' => 'المرشد الأكاديمي',
            'plain_password' => 'كلمة السر',
            'national_id_place' => 'جهة اصدار الرقم القومي',
            'nationality' => 'الجنسية',
            'country' => 'دولة الميلاد',
            'city' => 'محافظة الميلاد',
            'birth_date' => 'تاريخ الميلاد',
            'certificate_type' => 'الشهادة الحاصل عليها',
            'seat_number' => 'رقم جلوس الشهادة',
            'student_scores' => 'درجات الطالب',
            'total_score' => 'اجمالي المجموع الدرجات',
            'english_score' => 'درجة اللغة الانجليزية',
            'graduation_date' => 'تاريخ الحصول علي الشهادة',
            'enrollment_date' => 'تاريخ قيد الطالب بالمعهد',
            'application_category' => 'تصنيف التقديم',
            'religion' => 'الديانة',
            'address' => 'العنوان',
            'landline_phone' => 'التليفون الارضي',
            'guardian_job' => 'مهنة ولي الامر',
            'guardian_phone_1' => 'تليفون ولي الامر',
            'guardian_phone_2' => 'تليفون ولي الامر الثاني',
            'study_status' => 'تصنيف الطالب',
            'department' => 'التخصص',
            'is_foreign' => 'طالب وافد',
            'status_notes' => 'بيانات اخري',
            'military_education_passed' => 'التربية العسكرية',
            'year' => 'السنة الدراسية',
            'semester' => 'الترم',
        ],
    ],
    'student_profile' => [
        'menu' => 'شئون الطلبه',
        'label' => 'ملف الطالب',
        'actions' => [
            'view' => ['label' => 'فتح ملف الطالب', 'default_from' => 'students.view'],
            'print_report' => ['label' => 'طباعة تقرير الطالب', 'default_from' => 'students.view'],
        ],
        'sections' => [
            'summary' => 'بطاقة الطالب (الفرقة والمجموع)',
            'quick_details' => 'تفاصيل سريعة (الحالة والبريد والهاتف)',
            'notes' => 'ملاحظات إضافية',
            'personal' => 'تبويب المعلومات الشخصية والاتصال',
            'academic' => 'تبويب الشهادة والمسار الدراسي',
            'guardian' => 'بيانات ولي الأمر',
            'scores' => 'تبويب درجات المواد والمتطلبات',
            'military' => 'تبويب التربية العسكرية',
            'terms' => 'تبويب سجل الترمات',
            'activities' => ['label' => 'تبويب سجل الحركات', 'default_from' => 'student_activities.view'],
        ],
    ],
    'student_search' => [
        'menu' => 'شئون الطلبه',
        'label' => 'البحث عن طالب',
        'actions' => [
            'view' => ['label' => 'عرض الصفحة', 'default_from' => 'students.view'],
        ],
        'sections' => [
            'summary' => 'بطاقة الطالب وعدد الإنذارات',
            'details' => 'بيانات الطالب التفصيلية',
            'warnings' => 'سجل الإنذارات',
        ],
    ],
    'student_status' => [
        'menu' => 'شئون الطلبه',
        'label' => 'موقف الطالب',
        'actions' => [
            'view' => ['label' => 'عرض الصفحة', 'default_from' => 'students.view'],
        ],
        'sections' => [
            'info' => 'بيانات الطالب',
            'registrations' => 'المواد المسجلة بالترمات',
            'gpa' => 'المعدل الفصلي والساعات',
        ],
        'columns' => [
            'course_code' => 'كود المادة',
            'course_name' => 'اسم المادة',
            'hours' => 'عدد الساعات',
            'grade' => 'التقدير',
            'score' => 'الدرجة',
        ],
    ],
    'seat_numbers' => [
        'menu' => 'شئون الطلبه',
        'label' => 'أرقام الجلوس',
        'actions' => [
            'view' => ['label' => 'عرض الصفحة', 'default_from' => 'students.view'],
            'generate' => ['label' => 'توليد أرقام الجلوس', 'default_from' => 'students.view'],
        ],
    ],
    'student_excuses' => [
        'menu' => 'شئون الطلبه',
        'label' => 'الأعذار ووقف القيد',
        'actions' => ['view' => 'عرض', 'create' => 'إضافة عذر / وقف قيد', 'delete' => 'حذف'],
        'columns' => [
            'year' => 'السنة',
            'semester' => 'الترم',
            'type' => 'النوع',
            'reason' => 'السبب',
            'courses' => 'المواد',
            'recorded_by' => 'سجله',
        ],
    ],
    'student_withdrawals' => [
        'menu' => 'شئون الطلبه',
        'label' => 'سحب الملفات',
        'actions' => ['view' => 'عرض', 'create' => 'سحب ملف طالب', 'confirm_refund' => 'تأكيد صرف المستحقات'],
        'columns' => [
            'student' => 'الطالب',
            'semester' => 'الترم',
            'withdrawn_at' => 'تاريخ السحب',
            'withdrawn_by' => 'بواسطة',
            'refund_amount' => 'المستحقات',
            'status' => 'الحالة',
            'refund_confirmation' => 'تأكيد الصرف',
        ],
    ],
    'student_activities' => [
        'menu' => 'شئون الطلبه',
        'label' => 'سجل حركات الطلاب',
        'actions' => [
            'view' => 'عرض',
            'details' => ['label' => 'عرض تفاصيل الحركة (القيم السابقة والجديدة)', 'default_from' => 'student_activities.view'],
        ],
        'columns' => [
            'date' => 'التاريخ',
            'student' => 'الطالب',
            'action' => 'الحركة',
            'category' => 'القسم',
            'performed_by' => 'نفذها',
            'source' => 'المصدر',
        ],
    ],
    'fee_issuance' => [
        'menu' => 'شئون الطلبه',
        'label' => 'إصدار حافظة مصاريف',
        'actions' => [
            'view' => ['label' => 'عرض الصفحة', 'default_from' => 'finance.view'],
            'issue' => ['label' => 'إصدار الحوافظ', 'default_from' => 'finance.create'],
            'add_other_fee' => ['label' => 'إضافة مصروف آخر', 'default_from' => 'finance.create'],
            'remove_other_fee' => ['label' => 'حذف مصروف آخر', 'default_from' => 'finance.create'],
            'print_ticket' => ['label' => 'طباعة حافظة', 'default_from' => 'finance.view'],
            'delete_ticket' => ['label' => 'حذف حافظة غير مدفوعة', 'default_from' => 'finance.delete'],
        ],
        'sections' => [
            'administrative_fees' => 'المصاريف الإدارية والإضافية',
            'registration_fees' => 'مصاريف التسجيل الدراسي',
            'military_fees' => 'مصاريف التربية العسكرية',
            'other_fees' => 'مصاريف أخرى',
            'issued_tickets' => 'الحافظات الصادرة (غير المدفوعة)',
        ],
        'columns' => [
            'ticket_number' => 'رقم الحافظة',
            'fee_type' => 'نوع الرسوم',
            'term' => 'السنة/الترم',
            'amount' => 'المبلغ',
            'issued_at' => 'تاريخ الإصدار',
        ],
    ],
    'student_financial_status' => [
        'menu' => 'شئون الطلبه',
        'label' => 'بيان الحالة المالية',
        'actions' => [
            'view' => ['label' => 'عرض الصفحة', 'default_from' => 'finance.view'],
        ],
        'sections' => [
            'info' => 'بيانات الطالب',
            'summary' => 'ملخص الحالة المالية',
            'tickets' => 'الحافظات المالية',
        ],
        'columns' => [
            'details' => 'التفاصيل',
            'date' => 'التاريخ',
            'total' => 'الإجمالي',
            'paid' => 'المدفوع',
            'remaining' => 'المتبقي',
            'status' => 'الحالة',
        ],
    ],
    'student_cards_print' => [
        'menu' => 'شئون الطلبه',
        'label' => 'طباعة الكارنيهات',
        'actions' => [
            'view' => ['label' => 'طباعة الكارنيهات', 'default_from' => 'students.view'],
        ],
    ],
    'seat_numbers_print' => [
        'menu' => 'شئون الطلبه',
        'label' => 'طباعة أرقام الجلوس',
        'actions' => [
            'view' => ['label' => 'طباعة أرقام الجلوس', 'default_from' => 'students.view'],
        ],
    ],
    'certificates_print' => [
        'menu' => 'شئون الطلبه',
        'label' => 'طباعة شهادات التخرج',
        'actions' => [
            'view' => ['label' => 'طباعة شهادات التخرج', 'default_from' => 'students.view'],
        ],
    ],
    'student_warnings' => [
        'menu' => 'شئون الطلبه',
        'label' => 'تنبيه الطلاب',
        'actions' => ['view' => 'عرض', 'create' => 'إضافة تنبيه', 'delete' => 'إلغاء تنبيه'],
        'columns' => [
            'type' => 'النوع',
            'reason' => 'السبب',
            'created_at' => 'تاريخ الإضافة',
            'status' => 'الحالة',
        ],
    ],
    'student_transfers' => [
        'menu' => 'شئون الطلبه',
        'label' => 'تحويل التخصص',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء طلب تحويل', 'approve' => 'موافقة', 'reject' => 'رفض'],
        'sections' => [
            'fee_comparison' => 'مقارنة مصاريف التسجيل',
            'courses' => 'المواد التي سيتم إلغاء تسجيلها',
            'paid_tickets' => 'الحوافظ المدفوعة المستردة',
            'unpaid_tickets' => 'الحوافظ غير المدفوعة الملغاة',
        ],
        'columns' => [
            'student' => 'الطالب',
            'from' => 'من',
            'to' => 'إلى',
            'refund' => 'المسترد',
            'status' => 'الحالة',
            'requested_at' => 'تاريخ الطلب',
        ],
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
        'columns' => [
            'name' => 'الاسم',
            'email' => 'البريد الإلكتروني',
            'type' => 'النوع',
            'roles' => 'الأدوار',
            'permissions_count' => 'الصلاحيات المباشرة',
            'created_at' => 'تاريخ الإنشاء',
        ],
    ],
    'roles' => [
        'label' => 'الأدوار',
        'actions' => [
            'view' => ['label' => 'عرض', 'default_from' => 'users.view'],
            'create' => ['label' => 'إنشاء', 'default_from' => 'users.create'],
            'edit' => ['label' => 'تعديل', 'default_from' => 'users.edit'],
            'delete' => ['label' => 'حذف', 'default_from' => 'users.delete'],
        ],
    ],
    'transfer_equivalency' => [
        'label' => 'معادلة المحولين',
        'actions' => ['view' => 'عرض', 'create' => 'إنشاء', 'delete' => 'حذف'],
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
