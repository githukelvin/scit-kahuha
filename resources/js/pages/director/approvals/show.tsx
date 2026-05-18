import { Head, Link, router, useForm } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { MarkGrid } from '@/components/mark-grid';
import type { MarkGridState } from '@/components/mark-grid';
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
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import type { AssessmentType, MarkEnrollment, MarkRow } from '@/types/marks';

type ResultPreview = {
    enrollment_id: number;
    total_score: number;
    grade: 'A' | 'B' | 'C' | 'D' | 'F';
    credit_points: number;
};

type Offering = {
    id: number;
    status: string;
    unit?: { code: string; name: string; credit_hours: number };
    semester?: { name: string; academic_year: string };
    lecturer?: { name: string; email: string };
};

type Props = {
    offering: Offering;
    enrollments: MarkEnrollment[];
    marks: MarkRow[];
    previews: ResultPreview[];
    assessments: Record<AssessmentType, number>;
};

export default function ApprovalShow({
    offering,
    enrollments,
    marks,
    previews,
    assessments,
}: Props) {
    const [rejectOpen, setRejectOpen] = useState(false);

    const grid: MarkGridState = (() => {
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
    })();

    const previewsByEnrollment = Object.fromEntries(
        previews.map((p) => [p.enrollment_id, p]),
    );

    function onApprove() {
        if (
            confirm(
                `Approve and publish ${offering.unit?.code}? Results will be visible to students immediately.`,
            )
        ) {
            router.post(
                `/approvals/${offering.id}/approve`,
                {},
                { preserveScroll: true },
            );
        }
    }

    const reject = useForm({ reason: '' });
    function submitReject(e: React.FormEvent) {
        e.preventDefault();
        reject.post(`/approvals/${offering.id}/reject`, {
            preserveScroll: true,
            onSuccess: () => setRejectOpen(false),
        });
    }

    const enrolledWithName = enrollments.map((e) => ({
        ...e,
        preview: previewsByEnrollment[e.id],
    }));

    return (
        <>
            <Head title={`Review — ${offering.unit?.code ?? ''}`} />
            <div className="space-y-4 px-4 py-6">
                <Breadcrumb>
                    <BreadcrumbList>
                        <BreadcrumbItem>
                            <BreadcrumbLink asChild>
                                <Link href="/approvals">Approvals</Link>
                            </BreadcrumbLink>
                        </BreadcrumbItem>
                        <BreadcrumbSeparator />
                        <BreadcrumbItem>
                            <BreadcrumbPage>
                                {offering.unit?.code ?? 'Review'}
                            </BreadcrumbPage>
                        </BreadcrumbItem>
                    </BreadcrumbList>
                </Breadcrumb>

                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title={`${offering.unit?.code} — ${offering.unit?.name}`}
                        description={`${offering.semester?.name} ${offering.semester?.academic_year} · Lecturer: ${offering.lecturer?.name} · ${enrollments.length} students`}
                    />
                    <Badge variant="secondary">{offering.status}</Badge>
                </div>

                <h3 className="mt-6 text-sm font-semibold tracking-wide text-muted-foreground uppercase">
                    Submitted marks
                </h3>
                <MarkGrid
                    enrollments={enrollments}
                    marks={grid}
                    onCellChange={() => undefined}
                    assessments={assessments}
                    readOnly={true}
                />

                <h3 className="mt-6 text-sm font-semibold tracking-wide text-muted-foreground uppercase">
                    Computed results preview
                </h3>
                <div className="rounded-md border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Reg No</TableHead>
                                <TableHead>Name</TableHead>
                                <TableHead className="text-right">
                                    Total
                                </TableHead>
                                <TableHead>Grade</TableHead>
                                <TableHead className="text-right">
                                    Credit points
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {enrolledWithName.map((e) => (
                                <TableRow key={e.id}>
                                    <TableCell className="font-mono text-xs">
                                        {e.student?.reg_no}
                                    </TableCell>
                                    <TableCell>
                                        {e.student?.user?.name}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {e.preview?.total_score.toFixed(2) ??
                                            '—'}
                                    </TableCell>
                                    <TableCell>
                                        <Badge variant="outline">
                                            {e.preview?.grade ?? '—'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {e.preview?.credit_points.toFixed(2) ??
                                            '—'}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <div className="flex flex-wrap items-center justify-end gap-2 pt-4">
                    <Button
                        variant="destructive"
                        onClick={() => setRejectOpen(true)}
                    >
                        <X className="size-4" /> Reject
                    </Button>
                    <Button onClick={onApprove}>
                        <Check className="size-4" /> Approve &amp; Publish
                    </Button>
                </div>
            </div>

            <Dialog open={rejectOpen} onOpenChange={setRejectOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Reject mark sheet</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitReject} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="reason">
                                Reason (required, max 500 chars)
                            </Label>
                            <Textarea
                                id="reason"
                                name="reason"
                                rows={4}
                                maxLength={500}
                                required
                                value={reject.data.reason}
                                onChange={(e) =>
                                    reject.setData('reason', e.target.value)
                                }
                            />
                            <InputError message={reject.errors.reason} />
                            <p className="text-xs text-muted-foreground">
                                {reject.data.reason.length}/500
                            </p>
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setRejectOpen(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={reject.processing}
                            >
                                Reject &amp; return to lecturer
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
