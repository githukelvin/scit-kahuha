import { Head } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { DataTable } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Approvals', href: '/approvals' },
    { title: 'Complaints', href: '/approvals/complaints' },
];

type Row = {
    id: number;
    subject: string;
    status: string;
    student_name: string;
    student_reg_no: string | null;
    unit_code: string;
    semester: string;
    lecturer_name: string;
    resolution_preview: string | null;
    created_at: string;
    resolved_at: string | null;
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

export default function DirectorComplaintsAudit({
    complaints,
}: {
    complaints: Row[];
}) {
    const columns: ColumnDef<Row>[] = [
        {
            id: 'student',
            header: 'Student',
            accessorFn: (r) => r.student_name,
            cell: ({ row }) => (
                <div>
                    <div className="font-medium">
                        {row.original.student_name}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {row.original.student_reg_no}
                    </div>
                </div>
            ),
        },
        {
            id: 'unit',
            header: 'Unit',
            accessorFn: (r) => r.unit_code,
            cell: ({ row }) => (
                <div>
                    <div className="font-medium">{row.original.unit_code}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.original.semester}
                    </div>
                </div>
            ),
        },
        {
            id: 'lecturer',
            header: 'Lecturer',
            accessorFn: (r) => r.lecturer_name,
        },
        {
            id: 'subject',
            header: 'Subject',
            accessorFn: (r) => r.subject,
        },
        {
            id: 'status',
            header: 'Status',
            cell: ({ row }) => (
                <Badge
                    variant={STATUS_VARIANT[row.original.status] ?? 'outline'}
                >
                    {row.original.status.replace('_', ' ')}
                </Badge>
            ),
        },
        {
            id: 'resolution',
            header: 'Resolution',
            cell: ({ row }) =>
                row.original.resolution_preview ? (
                    <span className="text-xs">
                        {row.original.resolution_preview}
                    </span>
                ) : (
                    '—'
                ),
        },
        {
            id: 'filed_at',
            header: 'Filed',
            accessorFn: (r) => r.created_at,
            cell: ({ row }) => (
                <span className="text-xs text-muted-foreground">
                    {new Date(row.original.created_at).toLocaleString()}
                </span>
            ),
        },
    ];

    return (
        <>
            <Head title="Complaints Audit" />
            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Complaints Audit"
                    description="Read-only view of every complaint across the school. Lecturers handle resolution; this is for oversight only."
                />
                <DataTable
                    columns={columns}
                    data={complaints}
                    searchKey="student"
                    searchPlaceholder="Search by student name…"
                />
            </div>
        </>
    );
}

DirectorComplaintsAudit.layout = { breadcrumbs };
