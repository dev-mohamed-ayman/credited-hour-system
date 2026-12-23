<?php

namespace App\Livewire\Admin\Student;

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
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use WithFileUploads;

    public Student $student;

    // Student Basic Info
    public $name = '';

    public $religion = 'مسلم';

    public $gender = 'male';

    public $image;

    public $existing_image;

    public $birth_date;

    public $country_id;

    public $city_id;

    public $nationality_id;

    public $address = '';

    public $is_foreign = false;

    public $national_id = '';

    public $national_id_place = '';

    public $email = '';

    public $phone = '';

    public $landline_phone = '';

    public $guardian_job = '';

    public $guardian_phone_1 = '';

    public $guardian_phone_2 = '';

    // Certificate Info
    public $certificate_type_id;

    public $graduation_date;

    public $seat_number = '';

    public $score;

    public $requirements = [];

    // Application Info
    public $application_category;

    public $status;

    public $status_notes = '';

    public $specialization_id;

    public $department_id;

    public $level_id;

    public $study_status;

    public $username = '';

    public $password = '';

    #[Locked]
    public $year_id;

    #[Locked]
    public $semester;

    public $showFullForm = false;

    public function toggleFullForm()
    {
        $this->showFullForm = ! $this->showFullForm;
    }

    public function mount(Student $student)
    {
        $this->student = $student;
        $this->name = $student->name;
        $this->religion = $student->religion ?? 'مسلم';
        $this->gender = $student->gender;
        $this->existing_image = $student->image;
        $this->birth_date = $student->birth_date;
        $this->country_id = $student->country_id;
        $this->city_id = $student->city_id;
        $this->nationality_id = $student->nationality_id;
        $this->address = $student->address;
        $this->is_foreign = $student->is_foreign;
        $this->national_id = $student->national_id;
        $this->national_id_place = $student->national_id_place;
        $this->email = $student->email;
        $this->phone = $student->phone;
        $this->landline_phone = $student->landline_phone;
        $this->guardian_job = $student->guardian_job;
        $this->guardian_phone_1 = $student->guardian_phone_1;
        $this->guardian_phone_2 = $student->guardian_phone_2;

        $this->certificate_type_id = $student->certificate_type_id;
        $this->graduation_date = $student->graduation_date;
        $this->seat_number = $student->seat_number;
        $this->score = $student->score;

        $this->application_category = $student->application_category?->value;
        $this->status = $student->status?->value;
        $this->status_notes = $student->status_notes;
        $this->department_id = $student->department_id;
        $this->level_id = $student->level_id;
        $this->study_status = $student->study_status?->value;
        $this->username = $student->username;
        $this->year_id = $student->year_id;
        $this->semester = $student->semester?->value;

        if ($this->department_id) {
            $department = Department::find($this->department_id);
            if ($department) {
                $this->specialization_id = $department->specialization_id;
            }
        }

        // Load existing requirements
        $existingScores = StudentScore::where('student_id', $student->id)->get();
        foreach ($existingScores as $es) {
            $this->requirements[$es->specialization_requirement_id] = $es->score;
        }

        // Determine if full form should be shown (if some optional fields are filled)
        if ($this->birth_date || $this->address || $this->country_id || $this->image) {
            $this->showFullForm = true;
        } else {
            $this->showFullForm = false;
        }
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
        if ($this->selectedCertificateType && $this->score) {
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
    }

    public function updatedSpecializationId($value)
    {
        $this->department_id = null;
        $this->level_id = null;
        $this->dispatch('specialization-updated');

        if ($value) {
            $departments = Department::where('specialization_id', $value)->get(['id', 'name'])->toArray();
            $this->dispatch('departments-loaded', departments: $departments);
        } else {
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

    public function save()
    {
        abort_unless(auth()->user()->can('students.edit'), 403);

        $rules = [
            'name' => 'required|string|max:255',
            'national_id' => 'required|string|unique:students,national_id,'.$this->student->id,
            'specialization_id' => 'required|exists:specializations,id',
            'department_id' => 'required|exists:departments,id',
            'level_id' => 'required|exists:levels,id',
            'certificate_type_id' => 'required|exists:certificate_types,id',
            'score' => 'required|numeric|min:0',
            'username' => 'required|unique:students,username,'.$this->student->id,
            'password' => 'nullable|min:8',
            'gender' => 'required|in:male,female',
        ];

        // Validate Subject Requirements
        foreach ($this->specializationRequirements as $requirement) {
            $rules["requirements.{$requirement->id}"] = [
                'required',
                'numeric',
                "min:{$requirement->min_score}",
            ];
        }

        $rules = array_merge($rules, [
            'religion' => 'nullable|string',
            'image' => 'nullable|image|max:1024',
            'birth_date' => 'nullable|date',
            'country_id' => 'nullable|exists:countries,id',
            'city_id' => 'nullable|exists:cities,id',
            'nationality_id' => 'nullable|exists:nationalities,id',
            'address' => 'nullable|string|max:500',
            'national_id_place' => 'nullable|string|max:255',
            'graduation_date' => 'nullable|date',
            'seat_number' => 'nullable|string',
        ]);

        //        if ($this->showFullForm) {
        //            $rules = array_merge($rules, [
        //                'religion' => 'required|string',
        //                'image' => 'nullable|image|max:1024',
        //                'birth_date' => 'required|date',
        //                'country_id' => 'required|exists:countries,id',
        //                'city_id' => 'required|exists:cities,id',
        //                'nationality_id' => 'required|exists:nationalities,id',
        //                'address' => 'required|string|max:500',
        //                'national_id_place' => 'required|string|max:255',
        //                'graduation_date' => 'required|date',
        //                'seat_number' => 'required|string',
        //            ]);
        //        } else {
        //            $rules = array_merge($rules, [
        //                'religion' => 'nullable|string',
        //                'image' => 'nullable|image|max:1024',
        //                'birth_date' => 'nullable|date',
        //                'country_id' => 'nullable|exists:countries,id',
        //                'city_id' => 'nullable|exists:cities,id',
        //                'nationality_id' => 'nullable|exists:nationalities,id',
        //                'address' => 'nullable|string|max:500',
        //                'national_id_place' => 'nullable|string|max:255',
        //                'graduation_date' => 'nullable|date',
        //                'seat_number' => 'nullable|string',
        //            ]);
        //        }

        // Common fields with default validation
        $rules = array_merge($rules, [
            'email' => 'nullable|email|unique:students,email,'.$this->student->id,
            'phone' => 'nullable|string|max:20',
            'landline_phone' => 'nullable|string|max:20',
            'guardian_job' => 'nullable|string|max:255',
            'guardian_phone_1' => 'nullable|string|max:20',
            'guardian_phone_2' => 'nullable|string|max:20',
            'application_category' => 'required',
            'status' => 'required',
            'status_notes' => 'nullable|string|max:1000',
            'study_status' => 'required',
            'is_foreign' => 'boolean',
        ]);

        $validated = $this->validate($rules);

        // Convert empty strings to null
        $validated = array_map(fn ($value) => $value === '' ? null : $value, $validated);

        if ($this->image) {
            $validated['image'] = $this->image->store('students', 'public');
        } else {
            unset($validated['image']);
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        } else {
            $validated['plain_password'] = $validated['password'];
            $validated['password'] = bcrypt($validated['password']);
        }

        unset($validated['specialization_id']);
        unset($validated['requirements']);

        // Handle Academic Advisor re-assignment if department or level changed
        if ($this->student->department_id != $validated['department_id'] || $this->student->level_id != $validated['level_id']) {
            // Decrement old advisor's count
            if ($this->student->academicAdvisor) {
                $this->student->academicAdvisor->decrement('current_students');
            }

            // Find best new academic advisor
            $advisor = AcademicAdvisor::query()
                ->whereHas('assignments', function ($query) use ($validated) {
                    $query->where(function ($q) {
                        $q->where('specialization_id', $this->specialization_id)
                            ->orWhereNull('specialization_id');
                    })->where(function ($q) use ($validated) {
                        $q->where('department_id', $validated['department_id'])
                            ->orWhereNull('department_id');
                    })->where(function ($q) use ($validated) {
                        $q->where('level_id', $validated['level_id'])
                            ->orWhereNull('level_id');
                    });
                })
                ->whereColumn('current_students', '<', 'max_students')
                ->orderBy('current_students')
                ->first();

            if ($advisor) {
                $validated['academic_advisor_id'] = $advisor->id;
                $advisor->increment('current_students');
            } else {
                $validated['academic_advisor_id'] = null;
            }
        }

        $this->student->update($validated);

        // Update requirements
        StudentScore::where('student_id', $this->student->id)
            ->whereNotIn('specialization_requirement_id', array_keys($this->requirements))
            ->get()
            ->each->delete();

        foreach ($this->requirements as $reqId => $score) {
            StudentScore::updateOrCreate(
                ['student_id' => $this->student->id, 'specialization_requirement_id' => $reqId],
                ['score' => $score],
            );
        }

        session()->flash('success', 'تم تحديث بيانات الطالب بنجاح');

        return redirect()->route('students.index');
    }

    protected function validationAttributes(): array
    {
        $attributes = [];
        if ($this->specialization_id && $this->certificate_type_id) {
            foreach ($this->specializationRequirements as $requirement) {
                $attributes["requirements.{$requirement->id}"] = $requirement->subject_name;
            }
        }

        return $attributes;
    }

    protected function messages(): array
    {
        return [
            'requirements.*.min' => 'درجة :attribute يجب أن لا تقل عن :min للقبول في هذا التخصص.',
            'requirements.*.required' => 'درجة :attribute مطلوبة للقبول في هذا التخصص.',
        ];
    }

    public function render()
    {
        return view('livewire.admin.student.edit');
    }
}
