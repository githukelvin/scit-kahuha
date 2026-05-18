import { Head, Link, router } from '@inertiajs/react';
import { Lock, Send, Upload } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { countInvalidCells, MarkGrid } from '@/components/mark-grid';
import type { MarkGridState } from '@/components/mark-grid';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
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
import { ASSESSMENT_ORDER } from '@/types/marks';
import type {
    AssessmentType,
    MarkEnrollment,
    MarkOffering,
    MarkRow,
    MarkSavePayload,
} from '@/types/marks';

type Props = {
    offering: MarkOffering;
    enrollments: MarkEnrollment[];
    marks: MarkRow[];
    assessments: Record<AssessmentType, number>;
};

export default function MarksPage({
    offering,
    enrollments,
    marks,
    assessments,
}: Props) {
    const isLocked = offering.status !== 'open';

    const [grid, setGrid] = useState<MarkGridState>(() => {
        const map: MarkGridState = {};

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

    const invalidCount = countInvalidCells(enrollments, grid, assessments);

    function onCellChange(
        enrollmentId: number,
        type: AssessmentType,
        value: string,
    ) {
        setGrid((prev) => ({
            ...prev,
            [enrollmentId]: { ...prev[enrollmentId], [type]: value },
        }));
    }

    function collect(): MarkSavePayload {
        const payload: MarkSavePayload = { marks: [] };

        for (const enrollmentId of Object.keys(grid).map(Number)) {
            for (const type of ASSESSMENT_ORDER) {
                const v = grid[enrollmentId]?.[type];
                payload.marks.push({
                    enrollment_id: enrollmentId,
                    assessment_type: type,
                    score: v === '' || v === undefined ? null : Number(v),
                });
            }
        }

        return payload;
    }

    function onSave() {
        router.post(`/teaching/${offering.id}/marks`, collect(), {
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
                <Breadcrumb>
                    <BreadcrumbList>
                        <BreadcrumbItem>
                            <BreadcrumbLink asChild>
                                <Link href="/teaching">Teaching</Link>
                            </BreadcrumbLink>
                        </BreadcrumbItem>
                        <BreadcrumbSeparator />
                        <BreadcrumbItem>
                            <BreadcrumbPage>
                                {offering.unit?.code ?? 'Marks'}
                            </BreadcrumbPage>
                        </BreadcrumbItem>
                    </BreadcrumbList>
                </Breadcrumb>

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

                {!isLocked && offering.rejection_reason && (
                    <Alert variant="destructive">
                        <AlertDescription>
                            <strong>Director rejected this submission.</strong>{' '}
                            Reason: {offering.rejection_reason}
                        </AlertDescription>
                    </Alert>
                )}

                {isLocked && (
                    <Alert>
                        <AlertDescription>
                            This mark sheet has been{' '}
                            <strong>{offering.status}</strong>. Editing is
                            disabled.
                        </AlertDescription>
                    </Alert>
                )}

                <MarkGrid
                    enrollments={enrollments}
                    marks={grid}
                    onCellChange={onCellChange}
                    assessments={assessments}
                    readOnly={isLocked}
                />

                {invalidCount > 0 && !isLocked && (
                    <p className="text-sm text-red-600">
                        {invalidCount} cell(s) exceed the maximum allowed value.
                        Save and Submit are disabled until fixed.
                    </p>
                )}

                {!isLocked && (
                    <div className="flex flex-wrap items-center justify-end gap-2">
                        <Button
                            variant="outline"
                            onClick={() => setImportOpen(true)}
                        >
                            <Upload className="size-4" /> Import CSV
                        </Button>
                        <Button onClick={onSave} disabled={invalidCount > 0}>
                            Save draft
                        </Button>
                        <Button
                            variant="default"
                            onClick={onSubmit}
                            disabled={invalidCount > 0}
                        >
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
