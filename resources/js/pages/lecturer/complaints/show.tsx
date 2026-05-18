import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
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
import { Textarea } from '@/components/ui/textarea';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'My Teaching', href: '/teaching' },
    { title: 'Complaints', href: '/teaching/complaints' },
    { title: 'Detail', href: '#' },
];

type Mark = { assessment_type: string; score: number; max_score: number };
type Complaint = {
    id: number;
    subject: string;
    description: string;
    status: string;
    resolution: string | null;
    created_at: string;
    resolved_at: string | null;
    student: {
        name: string;
        email: string;
        reg_no: string;
        programme: string | null;
    };
    unit: { code: string; name: string; semester: string };
    marks: Mark[];
    result: { total_score: number; grade: string } | null;
};

const STATUS_VARIANT: Record<
    string,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    open: 'outline',
    in_review: 'secondary',
    resolved: 'default',
    rejected: 'destructive',
};

export default function LecturerComplaintsShow({
    complaint,
}: {
    complaint: Complaint;
}) {
    const closed =
        complaint.status === 'resolved' || complaint.status === 'rejected';
    const { data, setData, patch, processing, errors } = useForm({
        status: 'resolved',
        resolution: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        patch(`/teaching/complaints/${complaint.id}`);
    }

    return (
        <>
            <Head title={`Complaint — ${complaint.unit.code}`} />
            <div className="max-w-4xl space-y-6 px-4 py-6">
                <Heading
                    title={complaint.subject}
                    description={`${complaint.unit.code} — ${complaint.unit.name} (${complaint.unit.semester})`}
                />
                <div className="flex items-center gap-3">
                    <Badge
                        variant={STATUS_VARIANT[complaint.status] ?? 'outline'}
                    >
                        {complaint.status.replace('_', ' ')}
                    </Badge>
                    <span className="text-xs text-muted-foreground">
                        Filed {new Date(complaint.created_at).toLocaleString()}
                    </span>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Student</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-2 text-sm sm:grid-cols-2">
                        <div>
                            <span className="text-muted-foreground">Name:</span>{' '}
                            {complaint.student.name}
                        </div>
                        <div>
                            <span className="text-muted-foreground">
                                Reg no:
                            </span>{' '}
                            {complaint.student.reg_no}
                        </div>
                        <div>
                            <span className="text-muted-foreground">
                                Email:
                            </span>{' '}
                            {complaint.student.email}
                        </div>
                        <div>
                            <span className="text-muted-foreground">
                                Programme:
                            </span>{' '}
                            {complaint.student.programme ?? '—'}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Complaint</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="text-sm whitespace-pre-wrap">
                            {complaint.description}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Marks (read-only)</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Assessment</TableHead>
                                    <TableHead className="text-right">
                                        Score
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Max
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {complaint.marks.map((m) => (
                                    <TableRow key={m.assessment_type}>
                                        <TableCell className="capitalize">
                                            {m.assessment_type.replace(
                                                '_',
                                                ' ',
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {m.score}
                                        </TableCell>
                                        <TableCell className="text-right text-muted-foreground">
                                            {m.max_score}
                                        </TableCell>
                                    </TableRow>
                                ))}
                                {complaint.result && (
                                    <TableRow>
                                        <TableCell className="font-semibold">
                                            Total / Grade
                                        </TableCell>
                                        <TableCell className="text-right font-semibold">
                                            {complaint.result.total_score}
                                        </TableCell>
                                        <TableCell className="text-right font-semibold">
                                            {complaint.result.grade}
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                {closed ? (
                    <Card>
                        <CardHeader>
                            <CardTitle>Resolution</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            <p className="text-sm whitespace-pre-wrap">
                                {complaint.resolution}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                Closed{' '}
                                {complaint.resolved_at
                                    ? new Date(
                                          complaint.resolved_at,
                                      ).toLocaleString()
                                    : '—'}
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle>Respond</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="space-y-4">
                                <div className="space-y-2">
                                    <Label htmlFor="status">Decision</Label>
                                    <Select
                                        value={data.status}
                                        onValueChange={(v) =>
                                            setData('status', v)
                                        }
                                    >
                                        <SelectTrigger id="status">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="resolved">
                                                Resolved (concern addressed)
                                            </SelectItem>
                                            <SelectItem value="rejected">
                                                Rejected (no change needed)
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.status} />
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="resolution">
                                        Response to student
                                    </Label>
                                    <Textarea
                                        id="resolution"
                                        value={data.resolution}
                                        onChange={(e) =>
                                            setData(
                                                'resolution',
                                                e.target.value,
                                            )
                                        }
                                        rows={5}
                                        maxLength={1000}
                                    />
                                    <InputError message={errors.resolution} />
                                </div>
                                <Button type="submit" disabled={processing}>
                                    Send response & close
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

LecturerComplaintsShow.layout = { breadcrumbs };
