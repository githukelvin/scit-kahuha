export type Programme = {
    id: number;
    code: string;
    name: string;
    type: 'diploma' | 'btech';
    duration_semesters: number;
};

export type Semester = {
    id: number;
    name: string;
    academic_year: string;
    start_date: string;
    end_date: string;
    is_active: boolean;
};

export type Unit = {
    id: number;
    programme_id: number;
    code: string;
    name: string;
    credit_hours: number;
    programme?: Pick<Programme, 'id' | 'code' | 'name'>;
};

export type AdminUser = {
    id: number;
    name: string;
    email: string;
    roles: string[];
};

export type Student = {
    id: number;
    user_id: number;
    reg_no: string;
    programme_id: number;
    current_semester: number;
    year_admitted: number;
    user?: Pick<AdminUser, 'id' | 'name' | 'email'>;
    programme?: Pick<Programme, 'id' | 'code' | 'name'>;
};

export type UnitOffering = {
    id: number;
    unit_id: number;
    semester_id: number;
    lecturer_id: number;
    status: 'open' | 'submitted' | 'approved' | 'published';
    unit?: Pick<Unit, 'id' | 'code' | 'name'>;
    semester?: Pick<Semester, 'id' | 'name' | 'academic_year'>;
    lecturer?: Pick<AdminUser, 'id' | 'name' | 'email'>;
};

export type Enrollment = {
    id: number;
    student_id: number;
    unit_offering_id: number;
    status: 'active' | 'dropped' | 'completed';
    student?: Pick<Student, 'id' | 'reg_no'> & {
        user?: Pick<AdminUser, 'name'>;
    };
    unit_offering?: Pick<UnitOffering, 'id'> & {
        unit?: Pick<Unit, 'code' | 'name'>;
    };
};
