export type Grade = 'A' | 'B' | 'C' | 'D' | 'F';

export type TranscriptRow = {
    enrollment_id: number;
    unit_code: string;
    unit_name: string;
    credit_hours: number;
    status: string;
    pending: boolean;
    total_score: number | null;
    grade: Grade | null;
    credit_points: number | null;
};

export type TranscriptTotals = {
    credit_hours: number;
    credit_points: number;
    gpa: number | null;
    classification: string | null;
};

export type TranscriptSummary = {
    units_count: number;
    published_count: number;
    pending_count: number;
};

export type SemesterRef = {
    id: number;
    name: string;
    academic_year: string;
};
