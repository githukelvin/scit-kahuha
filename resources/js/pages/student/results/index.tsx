import { Head, router } from '@inertiajs/react';
import { Download, GraduationCap, TrendingUp } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { BreadcrumbItem } from '@/types';
import type {
    SemesterRef,
    TranscriptRow,
    TranscriptSummary,
    TranscriptTotals,
} from '@/types/student-transcript';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'My Results', href: '/my/results' },
];

type Props = {
    current_semester: SemesterRef | null;
    available_semesters: SemesterRef[];
    rows: TranscriptRow[];
    totals: TranscriptTotals | null;
    summary: TranscriptSummary | null;
    cumulative_gpa: number | null;
};

export default function StudentResults({
    current_semester,
    available_semesters,
    rows,
    totals,
    summary,
    cumulative_gpa,
}: Props) {
    function onSemesterChange(value: string) {
        router.visit(`/my/results/${value}`);
    }

    if (!current_semester) {
        return (
            <>
                <Head title="My Results" />
                <div className="space-y-6 px-4 py-6">
                    <Heading
                        title="My Results"
                        description="Your published academic results will appear here."
                    />
                    <Card>
                        <CardContent className="py-12 text-center text-muted-foreground">
                            No enrollments yet. Once you are enrolled in unit
                            offerings, your results will show up here as
                            lecturers and the director publish them.
                        </CardContent>
                    </Card>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title="My Results" />
            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="My Results"
                    description="Published academic results across your semesters."
                />

                <div className="grid gap-4 sm:grid-cols-2">
                    <Card>
                        <CardHeader className="flex flex-row items-center gap-3 space-y-0">
                            <TrendingUp className="size-5 text-muted-foreground" />
                            <CardTitle className="text-base">
                                Cumulative GPA
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="text-3xl font-semibold">
                                {cumulative_gpa !== null
                                    ? cumulative_gpa.toFixed(2)
                                    : '—'}
                            </div>
                            <CardDescription className="mt-1">
                                Across {available_semesters.length} semester
                                {available_semesters.length === 1
                                    ? ''
                                    : 's'}{' '}
                                you have enrollments in.
                            </CardDescription>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center gap-3 space-y-0">
                            <GraduationCap className="size-5 text-muted-foreground" />
                            <CardTitle className="text-base">
                                Semester
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Select
                                value={current_semester.id.toString()}
                                onValueChange={onSemesterChange}
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {available_semesters.map((s) => (
                                        <SelectItem
                                            key={s.id}
                                            value={s.id.toString()}
                                        >
                                            {s.name} · {s.academic_year}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <div className="flex items-end justify-between gap-4">
                            <div>
                                <CardTitle>
                                    {current_semester.name}{' '}
                                    {current_semester.academic_year}
                                </CardTitle>
                                <CardDescription>
                                    {summary?.units_count} unit
                                    {summary?.units_count === 1
                                        ? ''
                                        : 's'} · {summary?.published_count}{' '}
                                    published · {summary?.pending_count} pending
                                </CardDescription>
                            </div>
                            <Button asChild>
                                <a
                                    href={`/my/results/${current_semester.id}/pdf`}
                                >
                                    <Download className="size-4" /> Download PDF
                                </a>
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div className="rounded-md border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Code</TableHead>
                                        <TableHead>Unit</TableHead>
                                        <TableHead className="text-right">
                                            CH
                                        </TableHead>
                                        <TableHead className="text-right">
                                            Total
                                        </TableHead>
                                        <TableHead>Grade</TableHead>
                                        <TableHead className="text-right">
                                            CP
                                        </TableHead>
                                        <TableHead>Status</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {rows.length === 0 && (
                                        <TableRow>
                                            <TableCell
                                                colSpan={7}
                                                className="h-20 text-center text-muted-foreground"
                                            >
                                                No units in this semester.
                                            </TableCell>
                                        </TableRow>
                                    )}
                                    {rows.map((r) => (
                                        <TableRow key={r.enrollment_id}>
                                            <TableCell className="font-mono text-xs">
                                                {r.unit_code}
                                            </TableCell>
                                            <TableCell>{r.unit_name}</TableCell>
                                            <TableCell className="text-right">
                                                {r.credit_hours}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                {r.pending
                                                    ? '—'
                                                    : r.total_score?.toFixed(2)}
                                            </TableCell>
                                            <TableCell>
                                                {r.pending ? (
                                                    '—'
                                                ) : (
                                                    <Badge variant="outline">
                                                        {r.grade}
                                                    </Badge>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                {r.pending
                                                    ? '—'
                                                    : r.credit_points?.toFixed(
                                                          2,
                                                      )}
                                            </TableCell>
                                            <TableCell>
                                                <Badge
                                                    variant={
                                                        r.pending
                                                            ? 'secondary'
                                                            : 'default'
                                                    }
                                                >
                                                    {r.pending
                                                        ? 'Pending'
                                                        : r.status}
                                                </Badge>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>

                        {totals && (
                            <div className="mt-4 grid gap-4 rounded-md border bg-muted/30 p-4 sm:grid-cols-4">
                                <Stat
                                    label="Credit hours"
                                    value={totals.credit_hours.toString()}
                                />
                                <Stat
                                    label="Credit points"
                                    value={totals.credit_points.toFixed(2)}
                                />
                                <Stat
                                    label="Semester GPA"
                                    value={
                                        totals.gpa !== null
                                            ? totals.gpa.toFixed(2)
                                            : '—'
                                    }
                                />
                                <Stat
                                    label="Classification"
                                    value={totals.classification ?? '—'}
                                />
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

StudentResults.layout = { breadcrumbs };

function Stat({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <div className="text-xs tracking-wide text-muted-foreground uppercase">
                {label}
            </div>
            <div className="text-lg font-semibold">{value}</div>
        </div>
    );
}
