export type AssessmentType = 'cat1' | 'cat2' | 'assignment' | 'lab' | 'exam';

export type MarkEnrollment = {
    id: number;
    student_id: number;
    student?: {
        id: number;
        reg_no: string;
        user?: { id: number; name: string };
    };
};

export type MarkRow = {
    enrollment_id: number;
    assessment_type: AssessmentType;
    score: string | null;
    max_score: number;
};

export type MarkOffering = {
    id: number;
    status: string;
    rejection_reason?: string | null;
    unit?: { code: string; name: string };
    semester?: { name: string; academic_year: string };
};

export type MarkSavePayload = {
    marks: Array<{
        enrollment_id: number;
        assessment_type: AssessmentType;
        score: number | null;
    }>;
};

export const ASSESSMENT_ORDER: AssessmentType[] = [
    'cat1',
    'cat2',
    'assignment',
    'lab',
    'exam',
];

export const ASSESSMENT_LABEL: Record<AssessmentType, string> = {
    cat1: 'CAT 1',
    cat2: 'CAT 2',
    assignment: 'Asgn',
    lab: 'Lab',
    exam: 'Exam',
};

export function gradeFor(total: number): string {
    if (total >= 70) {
        return 'A';
    }

    if (total >= 60) {
        return 'B';
    }

    if (total >= 50) {
        return 'C';
    }

    if (total >= 40) {
        return 'D';
    }

    return 'F';
}
