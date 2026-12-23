<?php

namespace App\Livewire\Admin\Student;

use App\Enums\Student\ApplicationCategory;
use App\Enums\Student\StudentStatus;
use App\Enums\Student\StudyStatus;
use App\Models\AcademicAdvisor;
use App\Models\CertificateType;
use App\Models\City;
use App\Models\Country;
use App\Models\Department;
use App\Models\Level;
use App\Models\Nationality;
use App\Models\Specialization;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\Year;
use App\Rules\EgyptianNationalId;
use App\Rules\PassportNumber;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads;

    // Student Basic Info
    public $name = '';

    public $religion = '';

    public $gender = 'male';

    public $image;

    public $birth_date;

    public $country_id;

    public $city_id;

    public $nationality_id;

    public $address;

    public $is_foreign = false;

    /**
     * Which document national_id holds: an Egyptian national ID or a passport.
     */
    public string $identity_type = 'national_id';

    public $national_id;

    public $national_id_place;

    public $email;

    public $phone;

    public $landline_phone;

    public $guardian_job;

    public $guardian_phone_1;

    public $guardian_phone_2;

    // Certificate Info
    public $certificate_type_id;

    public $graduation_date;

    public $seat_number;

    public $score;

    public $requirements = [];

    // Application Info
    public $application_category;

    public $status;

    public $status_notes;

    public $specialization_id;

    public $department_id;

    public $level_id;

    public $study_status;

    public $username;

    public $password;

    #[Locked]
    public $year_id;

    #[Locked]
    public $semester;

    public $showFullForm = false;

    public function toggleFullForm()
    {
        $this->showFullForm = ! $this->showFullForm;
    }

    public function mount()
    {
        $this->password = Str::random(8);
        $this->application_category = ApplicationCategory::DIRECT->value;
        $this->status = StudentStatus::REGISTERED->value;
        $this->study_status = StudyStatus::FRESHMAN->value;

        $currentYear = Year::current();
        $this->year_id = $currentYear?->id;
        $this->semester = Year::currentSemester()?->value;
    }

    #[Computed]
    public function currentYear(): ?Year
    {
        return Year::current();
    }

    #[Computed]
    public function nationalities()
    {
        return Nationality::all();
    }

    #[Computed]
    public function countries()
    {
        return Country::all();
    }

    #[Computed]
    public function cities()
    {
        return $this->country_id ? City::where('country_id', $this->country_id)->get() : collect();
    }

    public function updatedCountryId($value)
    {
        $this->city_id = null;
        $this->dispatch('country-updated');

        $cities = $value ? City::where('country_id', $value)->get(['id', 'name'])->toArray() : [];
        $this->dispatch('cities-loaded', cities: $cities);
    }

    #[Computed]
    public function certificateTypes()
    {
        return CertificateType::all();
    }

    #[Computed]
    public function specializations()
    {
        return Specialization::latest()->get();
    }

    #[Computed]
    public function departments()
    {
        return $this->specialization_id ? Department::where('specialization_id', $this->specialization_id)->get() : collect();
    }

    #[Computed]
    public function levels()
    {
        return $this->department_id ? Level::whereHas('departments', fn ($q) => $q->where('department_id', $this->department_id))->get() : collect();
    }

    #[Computed]
    public function selectedCertificateType()
    {
        return $this->certificate_type_id ? CertificateType::find($this->certificate_type_id) : null;
    }

    #[Computed]
    public function percentageScore()
    {
        if ($this->selectedCertificateType && is_numeric($this->score) && $this->selectedCertificateType->total_score > 0) {
            return number_format(($this->score / $this->selectedCertificateType->total_score) * 100, 2).'%';
        }

        return '0%';
    }

    #[Computed]
    public function specializationRequirements()
    {
        if (! $this->selectedCertificateType || ! $this->specialization_id) {
            return collect();
        }

        return $this->selectedCertificateType->requirements()
            ->where('specialization_id', $this->specialization_id)
            ->get();
    }

    public function updatedCertificateTypeId($value)
    {
        $this->requirements = [];

        if (filled($this->score)) {
            $this->validateOnly('score');
        }
    }

    /**
     * Validate each field as soon as it changes, so mistakes show before saving.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['phone', 'guardian_phone_1', 'guardian_phone_2'], true)) {
            $this->{$property} = $this->normalizeDigits($this->{$property});
        }

        if (in_array($property, ['national_id', 'identity_type'], true)) {
            $this->national_id = $this->normalizeIdentityNumber($this->national_id);
            $property = 'national_id';

            if (blank($this->national_id)) {
                return;
            }
        }

        if (! array_key_exists($property, $this->rules())) {
            return;
        }

        $this->validateOnly($property);

        if ($property === 'national_id' && $this->identity_type === 'national_id') {
            $this->gender = EgyptianNationalId::gender($this->national_id) ?? $this->gender;
            $this->birth_date = EgyptianNationalId::birthDate($this->national_id)?->toDateString() ?? $this->birth_date;
        }
    }

    /**
     * The validation rules: the quick form needs only the basic fields, the full form
     * also requires the supplementary ones. Anything filled is format-checked either way.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $requiredInFullForm = $this->showFullForm ? 'required' : 'nullable';
        $phoneFormat = $this->is_foreign ? 'regex:/^\+?[0-9]{8,15}$/' : 'regex:/^01[0125][0-9]{8}$/';
        $certificateTotal = (float) ($this->selectedCertificateType?->total_score ?? 0);

        $rules = [
            'name' => ['required', 'string', 'min:3', 'max:255', 'regex:/^[\p{Arabic}a-zA-Z]+(\s+[\p{Arabic}a-zA-Z]+){2,}$/u'],
            'identity_type' => ['required', 'in:national_id,passport'],
            'national_id' => [
                'required',
                'string',
                $this->identity_type === 'passport' ? new PassportNumber : new EgyptianNationalId,
                Rule::unique('students', 'national_id'),
            ],
            'specialization_id' => ['required', 'exists:specializations,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'level_id' => ['required', 'exists:levels,id'],
            'certificate_type_id' => ['required', 'exists:certificate_types,id'],
            'score' => $certificateTotal > 0
                ? ['required', 'numeric', 'min:'.($certificateTotal / 2), 'max:'.$certificateTotal]
                : ['required', 'numeric', 'gt:0'],
            'password' => ['required', 'min:8'],
            'gender' => ['required', 'in:male,female'],

            'religion' => [$requiredInFullForm, 'in:مسلم,مسيحي'],
            'image' => [$requiredInFullForm, 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'birth_date' => [$requiredInFullForm, 'date', 'after:1940-01-01', 'before_or_equal:'.now()->subYears(14)->toDateString()],
            'country_id' => [$requiredInFullForm, 'exists:countries,id'],
            'city_id' => [$requiredInFullForm, Rule::exists('cities', 'id')->where('country_id', $this->country_id)],
            'nationality_id' => [$requiredInFullForm, 'exists:nationalities,id'],
            'address' => [$requiredInFullForm, 'string', 'min:5', 'max:500'],
            'national_id_place' => [$requiredInFullForm, 'string', 'min:2', 'max:255'],
            'graduation_date' => [$requiredInFullForm, 'date', 'before_or_equal:today', ...(filled($this->birth_date) ? ['after:birth_date'] : [])],
            'seat_number' => [$requiredInFullForm, 'alpha_num:ascii', 'max:20'],
            'phone' => [$requiredInFullForm, $phoneFormat, Rule::unique('students', 'phone')],

            'email' => ['nullable', 'email', 'max:255', Rule::unique('students', 'email')],
            'landline_phone' => ['nullable', 'regex:/^0[0-9]{7,10}$/'],
            'guardian_job' => ['nullable', 'string', 'max:255'],
            'guardian_phone_1' => ['nullable', $phoneFormat, 'different:phone'],
            'guardian_phone_2' => ['nullable', $phoneFormat, 'different:phone'],
            'application_category' => ['required', Rule::enum(ApplicationCategory::class)],
            'status' => ['required', Rule::enum(StudentStatus::class)],
            'status_notes' => ['nullable', 'string', 'max:1000'],
            'study_status' => ['required', Rule::enum(StudyStatus::class)],
            'is_foreign' => ['boolean'],
        ];

        foreach ($this->specializationRequirements as $requirement) {
            $rules["requirements.{$requirement->id}"] = [
                'required',
                'numeric',
                "min:{$requirement->min_score}",
                ...($certificateTotal > 0 ? ["max:{$certificateTotal}"] : []),
            ];
        }

        return $rules;
    }

    /**
     * Latin digits for Arabic-Indic ones, no spaces or dashes, upper case for passports.
     */
    private function normalizeIdentityNumber(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return strtoupper(preg_replace('/[\s\-]+/', '', $this->normalizeDigits($value)));
    }

    private function normalizeDigits(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return trim(strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]));
    }

    public function updatedSpecializationId($value)
    {
        $this->department_id = null;
        $this->level_id = null;
        $this->dispatch('specialization-updated');

        if ($value) {
            $specialization = Specialization::find($value);
            if ($specialization) {
                $this->username = Student::generateStudentCode($specialization->code);
            }

            $departments = Department::where('specialization_id', $value)->get(['id', 'name'])->toArray();
            $this->dispatch('departments-loaded', departments: $departments);
        } else {
            $this->username = '';
            $this->dispatch('departments-loaded', departments: []);
        }
    }

    public function updatedDepartmentId($value)
    {
        $this->level_id = null;
        $this->dispatch('department-updated');

        if ($value) {
            $levels = Level::whereHas('departments', fn ($q) => $q->where('department_id', $value))->get(['id', 'name'])->toArray();
            $this->dispatch('levels-loaded', levels: $levels);
        } else {
            $this->dispatch('levels-loaded', levels: []);
        }
    }

    public function save(Request $request)
    {
        abort_unless(auth()->user()->can('students.create'), 403);

        $validated = $this->validate();
        unset($validated['identity_type']);

        // Convert empty strings to null
        $validated = array_map(fn ($value) => $value === '' ? null : $value, $validated);

        if ($this->image) {
            $validated['image'] = $this->image->store('students', 'public');
        }

        // Store plain password and hash the other
        $validated['plain_password'] = $validated['password'];
        $validated['password'] = bcrypt($validated['password']);

        // Remove specialization_id as it's not in the students table
        unset($validated['specialization_id']);

        $validated['year_id'] = Year::current()?->id;
        $validated['semester'] = Year::currentSemester()?->value;
        unset($validated['requirements']);

        $specialization = Specialization::query()->findOrFail($this->specialization_id);

        try {
            $student = Cache::lock('student-code:'.strtoupper((string) $specialization->code), 15)
                ->block(10, fn () => $this->createStudent($validated, $specialization));
        } catch (LockTimeoutException) {
            $this->addError('specialization_id', 'يتم الآن إضافة طالب آخر في نفس التخصص. حاول مرة أخرى بعد لحظات.');

            return;
        }

        if ($student === null) {
            session()->flash('error', 'لا يوجد مرشد أكاديمي متاح لهذا التخصص والشعبة والمستوى. يرجى التواصل مع الإدارة.');
            $this->addError('specialization_id', 'لا يوجد مرشد أكاديمي متاح لهذا التخصص والشعبة والمستوى. يرجى التواصل مع الإدارة.');

            return;
        }

        session()->flash('success', 'تم إضافة الطالب بنجاح بالكود '.$student->username);

        return redirect()->route('students.index');
    }

    /**
     * Creates the student with a fresh code, so two staff adding students to the same
     * specialization at once never get the same code. Runs while holding the specialization's
     * code lock; the advisor row is locked so its capacity is never exceeded.
     * Returns null when no advisor has room.
     *
     * @param  array<string, mixed>  $validated
     */
    private function createStudent(array $validated, Specialization $specialization): ?Student
    {
        return DB::transaction(function () use ($validated, $specialization) {
            $advisor = AcademicAdvisor::query()
                ->where('is_active', true)
                ->whereHas('assignments', fn ($query) => $query
                    ->where(fn ($q) => $q->where('specialization_id', $specialization->id)->orWhereNull('specialization_id'))
                    ->where(fn ($q) => $q->where('department_id', $validated['department_id'])->orWhereNull('department_id'))
                    ->where(fn ($q) => $q->where('level_id', $validated['level_id'])->orWhereNull('level_id')))
                ->whereColumn('current_students', '<', 'max_students')
                ->orderBy('current_students')
                ->lockForUpdate()
                ->first();

            if ($advisor === null) {
                return null;
            }

            $student = Student::create([
                ...$validated,
                'username' => Student::generateStudentCode($specialization->code),
                'academic_advisor_id' => $advisor->id,
            ]);

            $advisor->increment('current_students');

            foreach ($this->requirements as $requirementId => $score) {
                StudentScore::create([
                    'student_id' => $student->id,
                    'specialization_requirement_id' => $requirementId,
                    'score' => $score,
                ]);
            }

            return $student;
        });
    }

    protected function validationAttributes(): array
    {
        $attributes = [
            'name' => 'اسم الطالب',
            'national_id' => $this->identity_type === 'passport' ? 'رقم جواز السفر' : 'الرقم القومي',
            'identity_type' => 'نوع الهوية',
            'specialization_id' => 'التخصص',
            'department_id' => 'الشعبة',
            'level_id' => 'الفرقة الدراسية',
            'certificate_type_id' => 'الشهادة',
            'score' => 'مجموع الطالب',
            'gender' => 'الجنس',
            'religion' => 'الديانة',
            'image' => 'صورة الطالب',
            'birth_date' => 'تاريخ الميلاد',
            'country_id' => 'الدولة',
            'city_id' => 'المدينة',
            'nationality_id' => 'الجنسية',
            'address' => 'العنوان',
            'national_id_place' => 'جهة صدور الرقم القومي',
            'graduation_date' => 'تاريخ الحصول على الشهادة',
            'seat_number' => 'رقم الجلوس',
            'email' => 'البريد الإلكتروني',
            'phone' => 'موبايل الطالب',
            'landline_phone' => 'التليفون الأرضي',
            'guardian_job' => 'وظيفة ولي الأمر',
            'guardian_phone_1' => 'تليفون ولي الأمر',
            'guardian_phone_2' => 'تليفون ولي الأمر الثاني',
            'application_category' => 'تصنيف التقديم',
            'status' => 'حالة القيد',
            'study_status' => 'الحالة الدراسية',
        ];

        if ($this->specialization_id && $this->certificate_type_id) {
            foreach ($this->specializationRequirements as $requirement) {
                $attributes["requirements.{$requirement->id}"] = $requirement->subject_name;
            }
        }

        return $attributes;
    }

    protected function messages(): array
    {
        $phoneHint = $this->is_foreign
            ? 'يجب أن يتكون من 8 إلى 15 رقماً ويمكن أن يبدأ بعلامة +.'
            : 'يجب أن يكون رقم موبايل مصري صحيح من 11 رقماً يبدأ بـ 010 أو 011 أو 012 أو 015.';

        return [
            'requirements.*.min' => 'درجة :attribute يجب أن لا تقل عن :min للقبول في هذا التخصص.',
            'requirements.*.max' => 'درجة :attribute لا يمكن أن تتجاوز :max.',
            'requirements.*.required' => 'درجة :attribute مطلوبة للقبول في هذا التخصص.',
            'name.regex' => 'اسم الطالب يجب أن يكون ثلاثياً على الأقل ويحتوي على حروف فقط.',
            'score.min' => 'مجموع الطالب يجب ألا يقل عن :min (50% من الدرجة الكلية للشهادة).',
            'score.max' => 'مجموع الطالب لا يمكن أن يتجاوز :max (الدرجة الكلية للشهادة).',
            'score.gt' => 'مجموع الطالب يجب أن يكون أكبر من صفر.',
            'national_id.unique' => ':attribute مسجل لطالب آخر.',
            'religion.required' => 'يجب اختيار الديانة.',
            'religion.in' => 'يجب اختيار الديانة.',
            'image.required' => 'صورة الطالب مطلوبة.',
            'birth_date.before_or_equal' => 'عمر الطالب يجب ألا يقل عن 14 سنة.',
            'birth_date.after' => 'تاريخ الميلاد غير صحيح.',
            'graduation_date.after' => 'تاريخ الحصول على الشهادة يجب أن يكون بعد تاريخ الميلاد.',
            'graduation_date.before_or_equal' => 'تاريخ الحصول على الشهادة لا يمكن أن يكون في المستقبل.',
            'seat_number.alpha_num' => 'رقم الجلوس يجب أن يحتوي على حروف إنجليزية وأرقام فقط.',
            'city_id.exists' => 'المدينة المختارة لا تتبع الدولة المختارة.',
            'phone.regex' => 'موبايل الطالب '.$phoneHint,
            'guardian_phone_1.regex' => 'تليفون ولي الأمر '.$phoneHint,
            'guardian_phone_2.regex' => 'تليفون ولي الأمر الثاني '.$phoneHint,
            'guardian_phone_1.different' => 'تليفون ولي الأمر يجب أن يكون مختلفاً عن موبايل الطالب.',
            'guardian_phone_2.different' => 'تليفون ولي الأمر يجب أن يكون مختلفاً عن موبايل الطالب.',
            'landline_phone.regex' => 'التليفون الأرضي غير صحيح.',
        ];
    }

    public function render()
    {
        return view('livewire.admin.student.create');
    }
}
