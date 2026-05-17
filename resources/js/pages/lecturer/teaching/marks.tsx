import { Head, router } from '@inertiajs/react';
import { Lock, Send, Upload } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Teaching', href: '/teaching' },
    { title: 'Marks', href: '#' },
];

type AssessmentType = 'cat1' | 'cat2' | 'assignment' | 'lab' | 'exam';

type Enrollment = {
    id: number;
    student_id: number;
    student?: {
        id: number;
        reg_no: string;
        user?: { id: number; name: string };
    };
};

type MarkRow = {
    enrollment_id: number;
    assessment_type: AssessmentType;
    score: string | null;
    max_score: number;
};

type Offering = {
    id: number;
    status: string;
    unit?: { code: string; name: string };
    semester?: { name: string; academic_year: string };
};

type Props = {
    offering: Offering;
    enrollments: Enrollment[];
    marks: MarkRow[];
    assessments: Record<AssessmentType, number>;
};

function gradeFor(total: number): string {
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

const ORDER: AssessmentType[] = ['cat1', 'cat2', 'assignment', 'lab', 'exam'];
const LABEL: Record<AssessmentType, string> = {
    cat1: 'CAT 1',
    cat2: 'CAT 2',
    assignment: 'Asgn',
    lab: 'Lab',
    exam: 'Exam',
};

export default function MarksPage({
    offering,
    enrollments,
    marks,
    assessments,
}: Props) {
    const isLocked = offering.status !== 'open';

    // Local state: { [enrollment_id]: { cat1, cat2, … } }
    const [grid, setGrid] = useState<
        Record<number, Partial<Record<AssessmentType, string>>>
    >(() => {
        const map: Record<number, Partial<Record<AssessmentType, string>>> = {};

        for (const e of enrollments) {
            map[e.id] = {};
        }

        for (const m of marks) {
            map[m.enrollment_id] = map[m.enrollment_id] ?? {};
            map[m.enrollment_id]![m.assessment_type] =
                m.score === null ? '' : String(m.score);
        }

        return map;
    });

    const [importOpen, setImportOpen] = useState(false);
    const [importing, setImporting] = useState(false);

    const totals = useMemo(() => {
        const t: Record<number, number> = {};

        for (const e of enrollments) {
            t[e.id] = ORDER.reduce((sum, type) => {
                const v = grid[e.id]?.[type];

                return sum + (v ? Number(v) || 0 : 0);
            }, 0);
        }

        return t;
    }, [grid, enrollments]);

    function updateCell(
        enrollmentId: number,
        type: AssessmentType,
        value: string,
    ) {
        setGrid((prev) => ({
            ...prev,
            [enrollmentId]: { ...prev[enrollmentId], [type]: value },
        }));
    }

    function onSave() {
        const payload: {
            marks: Array<{
                enrollment_id: number;
                assessment_type: AssessmentType;
                score: number | null;
            }>;
        } = {
            marks: [],
        };

        for (const enrollmentId of Object.keys(grid).map(Number)) {
            for (const type of ORDER) {
                const v = grid[enrollmentId]?.[type];
                payload.marks.push({
                    enrollment_id: enrollmentId,
                    assessment_type: type,
                    score: v === '' || v === undefined ? null : Number(v),
                });
            }
        }

        router.post(`/teaching/${offering.id}/marks`, payload, {
            preserveScroll: true,
        });
    }

    function onSubmit() {
        if (
            !confirm(
                'Submit this mark sheet for approval? You will not be able to edit after.',
            )
        ) {
            return;
        }

        router.post(
            `/teaching/${offering.id}/submit`,
            {},
            { preserveScroll: true },
        );
    }

    function onImport(e: FormEvent<HTMLFormElement>) {
        e.preventDefault();
        const formData = new FormData(e.currentTarget);
        setImporting(true);
        router.post(`/teaching/${offering.id}/marks/import`, formData, {
            preserveScroll: true,
            onFinish: () => {
                setImporting(false);
                setImportOpen(false);
            },
        });
    }

    return (
        <>
            <Head title={`Marks — ${offering.unit?.code ?? ''}`} />
            <div className="space-y-4 px-4 py-6">
                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title={`${offering.unit?.code} — ${offering.unit?.name}`}
                        description={`${offering.semester?.name} ${offering.semester?.academic_year} · ${enrollments.length} students enrolled`}
                    />
                    <div className="flex items-center gap-2">
                        {isLocked ? (
                            <Badge variant="secondary">
                                <Lock className="size-3" /> {offering.status}
                            </Badge>
                        ) : (
                            <Badge variant="outline">open</Badge>
                        )}
                    </div>
                </div>

                {isLocked && (
                    <Alert>
                        <AlertDescription>
                            This mark sheet has been{' '}
                            <strong>{offering.status}</strong>. Editing is
                            disabled.
                        </AlertDescription>
                    </Alert>
                )}

                <div className="rounded-md border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Reg No</TableHead>
                                <TableHead>Name</TableHead>
                                {ORDER.map((t) => (
                                    <TableHead key={t} className="text-right">
                                        {LABEL[t]} /{assessments[t]}
                                    </TableHead>
                                ))}
                                <TableHead className="text-right">
                                    Total
                                </TableHead>
                                <TableHead>Grade</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {enrollments.map((e) => {
                                const total = totals[e.id] ?? 0;

                                return (
                                    <TableRow key={e.id}>
                                        <TableCell className="font-mono text-xs">
                                            {e.student?.reg_no}
                                        </TableCell>
                                        <TableCell>
                                            {e.student?.user?.name}
                                        </TableCell>
                                        {ORDER.map((t) => (
                                            <TableCell
                                                key={t}
                                                className="p-1 text-right"
                                            >
                                                {isLocked ? (
                                                    <span>
                                                        {grid[e.id]?.[t] ?? '—'}
                                                    </span>
                                                ) : (
                                                    <Input
                                                        type="number"
                                                        min={0}
                                                        max={assessments[t]}
                                                        step="0.5"
                                                        className="h-8 w-20 text-right"
                                                        value={
                                                            grid[e.id]?.[t] ??
                                                            ''
                                                        }
                                                        onChange={(ev) =>
                                                            updateCell(
                                                                e.id,
                                                                t,
                                                                ev.target.value,
                                                            )
                                                        }
                                                    />
                                                )}
                                            </TableCell>
                                        ))}
                                        <TableCell className="text-right font-medium">
                                            {total.toFixed(1)}
                                        </TableCell>
                                        <TableCell>
                                            <Badge variant="outline">
                                                {gradeFor(total)}
                                            </Badge>
                                        </TableCell>
                                    </TableRow>
                                );
                            })}
                        </TableBody>
                    </Table>
                </div>

                {!isLocked && (
                    <div className="flex flex-wrap items-center justify-end gap-2">
                        <Button
                            variant="outline"
                            onClick={() => setImportOpen(true)}
                        >
                            <Upload className="size-4" /> Import CSV
                        </Button>
                        <Button onClick={onSave}>Save draft</Button>
                        <Button variant="default" onClick={onSubmit}>
                            <Send className="size-4" /> Submit for approval
                        </Button>
                    </div>
                )}
            </div>

            <Dialog open={importOpen} onOpenChange={setImportOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Import marks from CSV</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={onImport} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="file">CSV or XLSX file</Label>
                            <Input
                                id="file"
                                name="file"
                                type="file"
                                accept=".csv,.xlsx,.xls"
                                required
                            />
                            <p className="text-xs text-muted-foreground">
                                Columns:{' '}
                                <code>
                                    reg_no, cat1, cat2, assignment, lab, exam
                                </code>
                                . See <code>samples/marks-template.csv</code>.
                            </p>
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setImportOpen(false)}
                            >
                                Cancel
                            </Button>
                            <Button type="submit" disabled={importing}>
                                {importing ? 'Uploading…' : 'Upload'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

MarksPage.layout = { breadcrumbs };
