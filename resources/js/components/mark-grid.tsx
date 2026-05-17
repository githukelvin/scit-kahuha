import { useMemo } from 'react';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { ASSESSMENT_LABEL, ASSESSMENT_ORDER, gradeFor } from '@/types/marks';
import type { AssessmentType, MarkEnrollment } from '@/types/marks';

/** Local grid state, keyed by enrollment_id then assessment_type → string score (empty = unset). */
export type MarkGridState = Record<
    number,
    Partial<Record<AssessmentType, string>>
>;

interface MarkGridProps {
    enrollments: MarkEnrollment[];
    marks: MarkGridState;
    onCellChange: (
        enrollmentId: number,
        type: AssessmentType,
        value: string,
    ) => void;
    assessments: Record<AssessmentType, number>;
    readOnly: boolean;
}

/** Pure controlled spreadsheet grid; parent owns the state. */
export function MarkGrid({
    enrollments,
    marks,
    onCellChange,
    assessments,
    readOnly,
}: MarkGridProps) {
    const totals = useMemo(() => {
        const t: Record<number, number> = {};

        for (const e of enrollments) {
            t[e.id] = ASSESSMENT_ORDER.reduce((sum, type) => {
                const v = marks[e.id]?.[type];

                return sum + (v ? Number(v) || 0 : 0);
            }, 0);
        }

        return t;
    }, [marks, enrollments]);

    function isInvalid(enrollmentId: number, type: AssessmentType): boolean {
        const v = marks[enrollmentId]?.[type];

        if (v === undefined || v === '') {
            return false;
        }

        const n = Number(v);

        return Number.isNaN(n) || n < 0 || n > assessments[type];
    }

    return (
        <div className="rounded-md border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Reg No</TableHead>
                        <TableHead>Name</TableHead>
                        {ASSESSMENT_ORDER.map((t) => (
                            <TableHead key={t} className="text-right">
                                {ASSESSMENT_LABEL[t]} /{assessments[t]}
                            </TableHead>
                        ))}
                        <TableHead className="text-right">Total</TableHead>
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
                                <TableCell>{e.student?.user?.name}</TableCell>
                                {ASSESSMENT_ORDER.map((t) => {
                                    const invalid = isInvalid(e.id, t);

                                    return (
                                        <TableCell
                                            key={t}
                                            className="p-1 text-right"
                                        >
                                            {readOnly ? (
                                                <span>
                                                    {marks[e.id]?.[t] ?? '—'}
                                                </span>
                                            ) : (
                                                <Input
                                                    type="number"
                                                    min={0}
                                                    max={assessments[t]}
                                                    step="0.5"
                                                    aria-invalid={invalid}
                                                    className="h-8 w-20 text-right aria-invalid:border-red-500 aria-invalid:ring-red-500/30"
                                                    value={
                                                        marks[e.id]?.[t] ?? ''
                                                    }
                                                    onChange={(ev) =>
                                                        onCellChange(
                                                            e.id,
                                                            t,
                                                            ev.target.value,
                                                        )
                                                    }
                                                />
                                            )}
                                        </TableCell>
                                    );
                                })}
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
    );
}

/** Helper: count invalid cells across the whole grid. */
export function countInvalidCells(
    enrollments: MarkEnrollment[],
    marks: MarkGridState,
    assessments: Record<AssessmentType, number>,
): number {
    let count = 0;

    for (const e of enrollments) {
        for (const t of ASSESSMENT_ORDER) {
            const v = marks[e.id]?.[t];

            if (v === undefined || v === '') {
                continue;
            }

            const n = Number(v);

            if (Number.isNaN(n) || n < 0 || n > assessments[t]) {
                count++;
            }
        }
    }

    return count;
}
