<aside id="layout-menu" class="layout-menu menu-vertical menu">
    <div class="app-brand demo ">
        <a href="{{ route('dashboard') }}" class="app-brand-link">
            <span class="app-brand-logo demo">
                <img src="{{ asset('images/aboukir-logo.png') }}" alt="معاهد أبوقير العليا" class="brand-logo-sidebar">
                <img src="{{ asset('images/logo-icon.png') }}" alt="شعار المعهد" class="brand-logo-img brand-logo-collapsed">
            </span>
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="icon-base ti menu-toggle-icon d-none d-xl-block"></i>
            <i class="icon-base ti tabler-x d-block d-xl-none"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">

        @can('dashboard.view')
        <li class="menu-item {{isActiveRoute('dashboard')}}">
            <a href="{{route('dashboard')}}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-smart-home"></i>
                <div data-i18n="الصفحة الرئيسية">الصفحة الرئيسية</div>
            </a>
        </li>
        @endcan

        <li class="menu-item {{isActiveRoute('staff-access-map')}}">
            <a href="{{route('staff-access-map')}}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-sitemap"></i>
                <div data-i18n="خريطة صلاحيات الموظفين">خريطة صلاحيات الموظفين</div>
            </a>
        </li>

        @canany(['chairman_reports.students_stats', 'chairman_reports.registration_stats', 'chairman_reports.fees_stats', 'chairman_reports.finance_report'])
        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">تقارير الإدارة العليا</span>
        </li>
        @canany(['chairman_reports.students_stats', 'chairman_reports.registration_stats', 'chairman_reports.fees_stats'])
        <li class="menu-item {{isActiveRoute('chairman.semester-stats')}}">
            <a href="{{route('chairman.semester-stats')}}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-chart-bar"></i>
                <div data-i18n="إحصائيات الترم">إحصائيات الترم</div>
            </a>
        </li>
        @endcanany
        @can('chairman_reports.finance_report')
        <li class="menu-item {{isActiveRoute('chairman.finance-report')}}">
            <a href="{{route('chairman.finance-report')}}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-report-money"></i>
                <div data-i18n="تقرير المتحصلات المالية">تقرير المتحصلات المالية</div>
            </a>
        </li>
        @endcan
        @endcanany

        @canany(\App\Livewire\Admin\Reports\Index::hubPermissions())
        <li class="menu-item {{isActiveRoute('reports.*')}}">
            <a href="{{route('reports.index')}}" class="menu-link">
                <i class="menu-icon icon-base ti tabler-report-analytics"></i>
                <div data-i18n="التقارير">التقارير</div>
            </a>
        </li>
        @endcanany

        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">الطلاب والأكاديميا</span>
        </li>

        @canany(['students.create', 'students.view', 'student_search.view', 'student_status.view', 'seat_numbers.view', 'student_excuses.view', 'student_withdrawals.view', 'student_activities.view', 'fee_issuance.view', 'student_financial_status.view', 'student_cards_print.view', 'seat_numbers_print.view', 'certificates_print.view', 'student_warnings.view', 'student_transfers.view'])
    <li
        class="menu-item {{isActiveRoute(['students.*', 'print.student.cards.*', 'print.seat.numbers.*', 'print.certificates.*', 'student-warnings.*', 'student-search.*', 'student-activities.*', 'student-withdrawals.*', 'student-transfers.*', 'admin.finance.fee-issuance', 'admin.finance.student-financial-status', 'admin.student-affairs.student-status', 'admin.student-affairs.seat-numbers', 'admin.student-affairs.excuses'], true)}}"
    >
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-users"></i>
                <div data-i18n="شئون الطلبه">شئون الطلبه</div>
            </a>
            <ul class="menu-sub">
                @can('students.create')
                <li class="menu-item {{isActiveRoute('students.create')}}">
                    <a href="{{route('students.create')}}" class="menu-link">
                        <div data-i18n="اضافه طالب">اضافه طالب</div>
                    </a>
                </li>
                @endcan
                @can('students.view')
                <li class="menu-item {{isActiveRoute('students.index')}}">
                    <a href="{{route('students.index')}}" class="menu-link">
                        <div data-i18n="قائمة الطلاب">قائمة الطلاب</div>
                    </a>
                </li>
                @endcan
                @can('student_search.view')
                <li class="menu-item {{isActiveRoute('student-search.index')}}">
                    <a href="{{route('student-search.index')}}" class="menu-link">
                        <div data-i18n="البحث عن طالب">البحث عن طالب</div>
                    </a>
                </li>
                @endcan
                @can('student_status.view')
                <li class="menu-item {{isActiveRoute('admin.student-affairs.student-status')}}">
                    <a href="{{route('admin.student-affairs.student-status')}}" class="menu-link">
                        <div data-i18n="موقف الطالب">موقف الطالب</div>
                    </a>
                </li>
                @endcan
                @can('seat_numbers.view')
                <li class="menu-item {{isActiveRoute('admin.student-affairs.seat-numbers')}}">
                    <a href="{{route('admin.student-affairs.seat-numbers')}}" class="menu-link">
                        <div data-i18n="أرقام الجلوس">أرقام الجلوس</div>
                    </a>
                </li>
                @endcan
                @can('student_excuses.view')
                <li class="menu-item {{isActiveRoute('admin.student-affairs.excuses')}}">
                    <a href="{{route('admin.student-affairs.excuses')}}" class="menu-link">
                        <div data-i18n="الأعذار ووقف القيد">الأعذار ووقف القيد</div>
                    </a>
                </li>
                @endcan
                @can('student_withdrawals.view')
                <li class="menu-item {{isActiveRoute('student-withdrawals.index')}}">
                    <a href="{{route('student-withdrawals.index')}}" class="menu-link">
                        <div data-i18n="سحب الملفات">سحب الملفات</div>
                    </a>
                </li>
                @endcan
                @can('student_activities.view')
                <li class="menu-item {{isActiveRoute('student-activities.index')}}">
                    <a href="{{route('student-activities.index')}}" class="menu-link">
                        <div data-i18n="سجل حركات الطلاب">سجل حركات الطلاب</div>
                    </a>
                </li>
                @endcan
                @can('fee_issuance.view')
                <li class="menu-item {{isActiveRoute('admin.finance.fee-issuance')}}">
                    <a href="{{route('admin.finance.fee-issuance')}}" class="menu-link">
                        <div data-i18n="إصدار حافظة مصاريف">إصدار حافظة مصاريف</div>
                    </a>
                </li>
                @endcan
                @can('student_financial_status.view')
                <li class="menu-item {{isActiveRoute('admin.finance.student-financial-status')}}">
                    <a href="{{route('admin.finance.student-financial-status')}}" class="menu-link">
                        <div data-i18n="بيان الحالة المالية">بيان الحالة المالية</div>
                    </a>
                </li>
                @endcan
                @can('student_cards_print.view')
                <li class="menu-item {{isActiveRoute('print.student.cards.index')}}">
                    <a href="{{route('print.student.cards.index')}}" class="menu-link">
                        <div data-i18n="طباعة الكارنيهات">طباعة الكارنيهات</div>
                    </a>
                </li>
                @endcan
                @can('seat_numbers_print.view')
                <li class="menu-item {{isActiveRoute('print.seat.numbers.index')}}">
                    <a href="{{route('print.seat.numbers.index')}}" class="menu-link">
                        <div data-i18n="طباعة أرقام الجلوس">طباعة أرقام الجلوس</div>
                    </a>
                </li>
                @endcan
                @can('certificates_print.view')
                <li class="menu-item {{isActiveRoute('print.certificates.index')}}">
                    <a href="{{route('print.certificates.index')}}" class="menu-link">
                        <div data-i18n="طباعة شهادات التخرج">طباعة شهادات التخرج</div>
                    </a>
                </li>
                @endcan
                @can('student_warnings.view')
                <li class="menu-item {{isActiveRoute('student-warnings.*')}}">
                    <a href="{{route('student-warnings.index')}}" class="menu-link">
                        <div data-i18n="تنبيه الطلاب">تنبيه الطلاب</div>
                    </a>
                </li>
                @endcan
                @can('student_transfers.view')
                <li class="menu-item {{isActiveRoute('student-transfers.*')}}">
                    <a href="{{route('student-transfers.index')}}" class="menu-link">
                        <div data-i18n="تحويل التخصص">تحويل التخصص</div>
                    </a>
                </li>
                @endcan
            </ul>
        </li>
        @endcanany

        @canany(['course_registrations.view', 'results.upload', 'results.edit', 'results.history', 'results.notes', 'results.publish', 'results.sheets', 'results.reports', 'results.signatures', 'term_closures.view', 'courses.view', 'grades.view', 'academic_advisors.view', 'military_education.view', 'transfer_equivalency.view'])
        <li class="menu-item {{isActiveRoute(['course-registrations.*', 'registration-records.*', 'registration-log.*', 'results.*', 'courses.*', 'grades.*', 'academic-advisors.*', 'military-education-courses.*', 'admin.transfer-equivalency.*'], true)}}">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-book"></i>
                <div data-i18n="الشئون الأكاديمية">الشئون الأكاديمية</div>
            </a>
            <ul class="menu-sub">
                @can('course_registrations.view')
                <li class="menu-item {{isActiveRoute('course-registrations.*')}}">
                    <a href="{{route('course-registrations.index')}}" class="menu-link">
                        <div data-i18n="تسجيل المواد">تسجيل المواد</div>
                    </a>
                </li>
                <li class="menu-item {{isActiveRoute('registration-records.*')}}">
                    <a href="{{route('registration-records.index')}}" class="menu-link">
                        <div data-i18n="سجلات التسجيل">سجلات التسجيل</div>
                    </a>
                </li>
                <li class="menu-item {{isActiveRoute('registration-log.*')}}">
                    <a href="{{route('registration-log.index')}}" class="menu-link">
                        <div data-i18n="سجل التسجيلات">سجل التسجيلات</div>
                    </a>
                </li>
                @endcan

                @can('results.upload')
                <li class="menu-item {{isActiveRoute('results.upload')}}">
                    <a href="{{route('results.upload')}}" class="menu-link">
                        <div data-i18n="رفع النتيجة">رفع النتيجة</div>
                    </a>
                </li>
                @endcan

                @foreach([
                    ['results.edit', 'results.edit', 'تعديل نتيجة طالب'],
                    ['results.history', 'results.changes', 'سجل تعديلات النتائج'],
                    ['results.notes', 'results.notes', 'ملاحظات الطلاب'],
                    ['results.publish', 'results.publication', 'إعلان النتيجة'],
                    ['results.sheets', 'results.grade-sheets.index', 'كشوف الدرجات'],
                    ['results.reports', 'results.reports', 'تقارير النتائج'],
                    ['results.signatures', 'results.signatures', 'إعدادات التوقيعات'],
                ] as [$permission, $routeName, $label])
                    @can($permission)
                    <li class="menu-item {{isActiveRoute($routeName)}}">
                        <a href="{{route($routeName)}}" class="menu-link">
                            <div data-i18n="{{ $label }}">{{ $label }}</div>
                        </a>
                    </li>
                    @endcan
                @endforeach

                @can('term_closures.view')
                <li class="menu-item {{isActiveRoute('results.term-closure')}}">
                    <a href="{{route('results.term-closure')}}" class="menu-link">
                        <div data-i18n="إجراءات نهاية الترم">إجراءات نهاية الترم</div>
                    </a>
                </li>
                @endcan
                
                @can('courses.view')
                <li class="menu-item {{isActiveRoute('courses.*')}}">
                    <a href="{{route('courses.index')}}" class="menu-link">
                        <div data-i18n="المواد الدراسية">المواد الدراسية</div>
                    </a>
                </li>
                @endcan

                @can('lecture_schedules.view')
                <li class="menu-item {{isActiveRoute('lecture-schedules.*')}}">
                    <a href="{{route('lecture-schedules.index')}}" class="menu-link">
                        <div data-i18n="جدول المحاضرات">جدول المحاضرات</div>
                    </a>
                </li>
                @endcan

                @can('venues.view')
                <li class="menu-item {{isActiveRoute('venues.*')}}">
                    <a href="{{route('venues.index')}}" class="menu-link">
                        <div data-i18n="الأماكن والمدرجات">الأماكن والمدرجات</div>
                    </a>
                </li>
                @endcan

                @can('exam_schedules.view')
                <li class="menu-item {{isActiveRoute('exam-schedules.*')}}">
                    <a href="{{route('exam-schedules.index')}}" class="menu-link">
                        <div data-i18n="جدول الامتحانات">جدول الامتحانات</div>
                    </a>
                </li>
                @endcan

                @can('grades.view')
                <li class="menu-item {{isActiveRoute('grades.*')}}">
                    <a href="{{route('grades.index')}}" class="menu-link">
                        <div data-i18n="التقييمات">التقييمات</div>
                    </a>
                </li>
                @endcan

                @can('academic_advisors.view')
                <li class="menu-item {{isActiveRoute('academic-advisors.*')}}">
                    <a href="{{route('academic-advisors.index')}}" class="menu-link">
                        <div data-i18n="المرشدين الأكاديميين">المرشدين الأكاديميين</div>
                    </a>
                </li>
                @endcan

                @can('military_education.view')
                <li class="menu-item {{isActiveRoute('military-education-courses.*')}}">
                    <a href="{{route('military-education-courses.index')}}" class="menu-link">
                        <div data-i18n="التربية العسكرية">التربية العسكرية</div>
                    </a>
                </li>
                @endcan

                @can('transfer_equivalency.view')
                <li class="menu-item {{isActiveRoute('admin.transfer-equivalency.*')}}">
                    <a href="{{route('admin.transfer-equivalency.index')}}" class="menu-link">
                        <div data-i18n="معادلة المحولين">معادلة المحولين</div>
                    </a>
                </li>
                @endcan
            </ul>
        </li>
        @endcanany

        @canany(['instructors.view', 'instructors.assign_courses', 'learning_platform.view', 'surveys.view', 'student_notifications.view'])
        <li class="menu-item {{isActiveRoute(['instructors.*', 'platform.*', 'surveys.*'], true)}}">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-school"></i>
                <div data-i18n="المنصة التعليمية">المنصة التعليمية</div>
            </a>
            <ul class="menu-sub">
                @can('instructors.view')
                <li class="menu-item {{isActiveRoute(['instructors.index', 'instructors.create', 'instructors.edit'])}}">
                    <a href="{{route('instructors.index')}}" class="menu-link">
                        <div data-i18n="أعضاء هيئة التدريس">أعضاء هيئة التدريس</div>
                    </a>
                </li>
                @endcan
                @can('instructors.assign_courses')
                <li class="menu-item {{isActiveRoute('instructors.assignments')}}">
                    <a href="{{route('instructors.assignments')}}" class="menu-link">
                        <div data-i18n="توزيع المواد">توزيع المواد</div>
                    </a>
                </li>
                @endcan
                @can('learning_platform.view')
                <li class="menu-item {{isActiveRoute('platform.materials*')}}">
                    <a href="{{route('platform.materials')}}" class="menu-link">
                        <div data-i18n="محتوى المواد">محتوى المواد</div>
                    </a>
                </li>
                <li class="menu-item {{isActiveRoute('platform.exams*')}}">
                    <a href="{{route('platform.exams')}}" class="menu-link">
                        <div data-i18n="امتحانات المنصة">امتحانات المنصة</div>
                    </a>
                </li>
                @endcan
                @can('student_notifications.view')
                <li class="menu-item {{isActiveRoute('platform.student-notifications')}}">
                    <a href="{{route('platform.student-notifications')}}" class="menu-link">
                        <div data-i18n="إشعارات الطلاب">إشعارات الطلاب</div>
                    </a>
                </li>
                @endcan
                @can('surveys.view')
                <li class="menu-item {{isActiveRoute('surveys.*')}}">
                    <a href="{{route('surveys.index')}}" class="menu-link">
                        <div data-i18n="استبيانات المواد">استبيانات المواد</div>
                    </a>
                </li>
                @endcan
            </ul>
        </li>
        @endcanany

        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">الإدارة المالية</span>
        </li>

        @can('finance.view')
        <li class="menu-item {{isActiveRoute(['admin.finance.fee-payment', 'admin.finance.student-financial-status', 'admin.finance.wallet-management', 'admin.finance.wallets-report', 'admin.finance.students-review', 'admin.finance.daily-payments', 'admin.finance.discounts'], true)}}">
            <a href="javascript:void(0)" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-currency-dollar"></i>
                <div data-i18n="المالية">المالية</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item {{ isActiveRoute('admin.finance.fee-payment') }}">
                    <a href="{{ route('admin.finance.fee-payment') }}" class="menu-link">
                        <div data-i18n="سداد الحافظة">سداد الحافظة</div>
                    </a>
                </li>
                <li class="menu-item {{ isActiveRoute('admin.finance.daily-payments') }}">
                    <a href="{{ route('admin.finance.daily-payments') }}" class="menu-link">
                        <div data-i18n="Daily Payments Review">مراجعة اليوميات</div>
                    </a>
                </li>
                <li class="menu-item {{ isActiveRoute('admin.finance.students-review') }}">
                    <a href="{{ route('admin.finance.students-review') }}" class="menu-link">
                        <div data-i18n="Students Payments Review">مراجعة الطلاب</div>
                    </a>
                </li>
                <li class="menu-item {{ isActiveRoute('admin.finance.student-financial-status') }}">
                    <a href="{{ route('admin.finance.student-financial-status') }}" class="menu-link">
                        <div data-i18n="Student Financial Status">موقف الطالب المالي</div>
                    </a>
                </li>
                <li class="menu-item {{ isActiveRoute('admin.finance.wallet-management') }}">
                    <a href="{{ route('admin.finance.wallet-management') }}" class="menu-link">
                        <div data-i18n="Student Wallet">محفظة الطالب</div>
                    </a>
                </li>
                <li class="menu-item {{ isActiveRoute('admin.finance.wallets-report') }}">
                    <a href="{{ route('admin.finance.wallets-report') }}" class="menu-link">
                        <div data-i18n="Wallets Report">تقرير الحافظات</div>
                    </a>
                </li>
                @can('discounts.view')
                <li class="menu-item {{ isActiveRoute('admin.finance.discounts') }}">
                    <a href="{{ route('admin.finance.discounts') }}" class="menu-link">
                        <div data-i18n="Student Discounts">خصومات الطلاب</div>
                    </a>
                </li>
                @endcan
            </ul>
        </li>
        @endcan

        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">إعدادات النظام</span>
        </li>

        @canany(['departments.view', 'sections.view', 'levels.view', 'certificate_types.view', 'countries.view', 'cities.view', 'nationalities.view'])
        <li class="menu-item {{isActiveRoute(['departments.*', 'sections.*', 'levels.*', 'certificate-types.*', 'countries.*', 'cities.*', 'nationalities.*'], true)}}">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-database"></i>
                <div data-i18n="البيانات الأساسية">البيانات الأساسية</div>
            </a>
            <ul class="menu-sub">
                @can('departments.view')
                <li class="menu-item {{isActiveRoute('departments.*')}}">
                    <a href="{{route('departments.index')}}" class="menu-link">
                        <div data-i18n="التخصصات">التخصصات</div>
                    </a>
                </li>
                @endcan
                @can('sections.view')
                <li class="menu-item {{isActiveRoute('sections.*')}}">
                    <a href="{{route('sections.index')}}" class="menu-link">
                        <div data-i18n="الشعب">الشعب</div>
                    </a>
                </li>
                @endcan
                @can('levels.view')
                <li class="menu-item {{isActiveRoute('levels.*')}}">
                    <a href="{{route('levels.index')}}" class="menu-link">
                        <div data-i18n="الفرق الدراسية">الفرق الدراسية</div>
                    </a>
                </li>
                @endcan
                @can('certificate_types.view')
                <li class="menu-item {{isActiveRoute('certificate-types.*')}}">
                    <a href="{{route('certificate-types.index')}}" class="menu-link">
                        <div data-i18n="الشهادات">الشهادات</div>
                    </a>
                </li>
                @endcan
                @can('countries.view')
                <li class="menu-item {{isActiveRoute('countries.*')}}">
                    <a href="{{route('countries.index')}}" class="menu-link">
                        <div data-i18n="الدول">الدول</div>
                    </a>
                </li>
                @endcan
                @can('cities.view')
                <li class="menu-item {{isActiveRoute('cities.*')}}">
                    <a href="{{route('cities.index')}}" class="menu-link">
                        <div data-i18n="المدن">المدن</div>
                    </a>
                </li>
                @endcan
                @can('nationalities.view')
                <li class="menu-item {{isActiveRoute('nationalities.*')}}">
                    <a href="{{route('nationalities.index')}}" class="menu-link">
                        <div data-i18n="الجنسيات">الجنسيات</div>
                    </a>
                </li>
                @endcan
            </ul>
        </li>
        @endcanany

        @canany(['registration_fees.view', 'additional_fees.view', 'years.view', 'users.view', 'roles.view', 'settings.view', 'course_registration_settings.view'])
        <li class="menu-item {{isActiveRoute(['registration-fees.*', 'additional-fees.*', 'years.*', 'users.*', 'roles.*', 'setting.*', 'course-registration-settings.*'], true)}}">
            <a href="javascript:void(0)" class="menu-link menu-toggle">
                <i class="menu-icon icon-base ti tabler-settings"></i>
                <div data-i18n="الإعدادات المتقدمة">الإعدادات المتقدمة</div>
            </a>
            <ul class="menu-sub">
                @can('settings.view')
                <li class="menu-item {{isActiveRoute('setting.*')}}">
                    <a href="{{route('setting.index')}}" class="menu-link">
                        <div data-i18n="الإعدادات العامة">الإعدادات العامة</div>
                    </a>
                </li>
                @endcan

                @can('course_registration_settings.view')
                <li class="menu-item {{isActiveRoute('course-registration-settings.*')}}">
                    <a href="{{route('course-registration-settings.index')}}" class="menu-link">
                        <div data-i18n="إعدادات تسجيل المواد">إعدادات تسجيل المواد</div>
                    </a>
                </li>
                @endcan

                @can('users.view')
                <li class="menu-item {{isActiveRoute('users.*')}}">
                    <a href="{{route('users.index')}}" class="menu-link">
                        <div data-i18n="إدارة المستخدمين">إدارة المستخدمين</div>
                    </a>
                </li>
                @endcan

                @can('roles.view')
                <li class="menu-item {{isActiveRoute('roles.*')}}">
                    <a href="{{route('roles.index')}}" class="menu-link">
                        <div data-i18n="الأدوار">الأدوار</div>
                    </a>
                </li>
                @endcan

                @canany(['registration_fees.view', 'additional_fees.view', 'years.view'])
                <li class="menu-item {{isActiveRoute(['registration-fees.*', 'additional-fees.*', 'years.*', 'fee-templates.*'], true)}}">
                    <a href="javascript:void(0)" class="menu-link menu-toggle">
                        <div data-i18n="إعدادات النظام">إعدادات النظام</div>
                    </a>
                    <ul class="menu-sub">
                        @can('registration_fees.view')
                        <li class="menu-item {{isActiveRoute('registration-fees.*')}}">
                            <a href="{{route('registration-fees.index')}}" class="menu-link">
                                <div data-i18n="مصروفات التسجيل">مصروفات التسجيل</div>
                            </a>
                        </li>
                        @endcan
                        @can('additional_fees.view')
                        <li class="menu-item {{isActiveRoute('additional-fees.*')}}">
                            <a href="{{route('additional-fees.index')}}" class="menu-link">
                                <div data-i18n="رسوم إضافية">رسوم إضافية</div>
                            </a>
                        </li>
                        <li class="menu-item {{isActiveRoute('fee-templates.*')}}">
                            <a href="{{route('fee-templates.index')}}" class="menu-link">
                                <div data-i18n="قوالب المصاريف">قوالب المصاريف</div>
                            </a>
                        </li>
                        @endcan
                        @can('years.view')
                        <li class="menu-item {{isActiveRoute('years.*')}}">
                            <a href="{{route('years.index')}}" class="menu-link">
                                <div data-i18n="السنوات الدراسية">السنوات الدراسية</div>
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endcanany
            </ul>
        </li>
        @endcanany

    </ul>
</aside>

<div class="menu-mobile-toggler d-xl-none rounded-1">
    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large text-bg-secondary p-2 rounded-1">
        <i class="ti tabler-menu icon-base"></i>
        <i class="ti tabler-chevron-right icon-base"></i>
    </a>
</div>