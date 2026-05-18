import { Head, Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { DataTable } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'My Teaching', href: '/teaching' },
    { title: 'Complaints', href: '/teaching/complaints' },
];

type Row = {
    id: number;
    subject: string;
    status: string;
    student_name: string | null;
    student_reg_no: string | null;
    unit_code: string;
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

export default function LecturerComplaintsIndex({
    complaints,
}: {
    complaints: Row[];
}) {
    const columns: ColumnDef<Row>[] = [
        {
            id: 'student',
            header: 'Student',
            accessorFn: (r) => r.student_name ?? '',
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
        },
        {
            id: 'subject',
            header: 'Subject',
            cell: ({ row }) => (
                <Link
                    href={`/teaching/complaints/${row.original.id}`}
                    className="font-medium hover:underline"
                >
                    {row.original.subject}
                </Link>
            ),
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
            <Head title="Complaints" />
            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Complaints"
                    description="Concerns raised by your students on published unit results. Click a row to respond."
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

LecturerComplaintsIndex.layout = { breadcrumbs };
