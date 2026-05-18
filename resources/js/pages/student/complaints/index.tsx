import { Head, Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Plus } from 'lucide-react';
import { DataTable } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'My Complaints', href: '/my/complaints' },
];

type Row = {
    id: number;
    subject: string;
    status: string;
    unit_code: string;
    unit_name: string;
    semester: string;
    lecturer_name: string | null;
    resolution: string | null;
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

export default function StudentComplaintsIndex({
    complaints,
}: {
    complaints: Row[];
}) {
    const columns: ColumnDef<Row>[] = [
        {
            id: 'unit',
            header: 'Unit',
            accessorFn: (r) => r.unit_code,
            cell: ({ row }) => (
                <div>
                    <div className="font-medium">{row.original.unit_code}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.original.unit_name}
                    </div>
                </div>
            ),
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
            id: 'filed_at',
            header: 'Filed',
            accessorFn: (r) => r.created_at,
            cell: ({ row }) => (
                <span className="text-xs text-muted-foreground">
                    {new Date(row.original.created_at).toLocaleString()}
                </span>
            ),
        },
        {
            id: 'resolved_at',
            header: 'Resolved',
            cell: ({ row }) =>
                row.original.resolved_at ? (
                    <span className="text-xs text-muted-foreground">
                        {new Date(row.original.resolved_at).toLocaleString()}
                    </span>
                ) : (
                    '—'
                ),
        },
    ];

    return (
        <>
            <Head title="My Complaints" />
            <div className="space-y-6 px-4 py-6">
                <div className="flex items-start justify-between">
                    <Heading
                        title="My Complaints"
                        description="Raise concerns about your published results. The lecturer for the unit will review and respond."
                    />
                    <Button asChild>
                        <Link href="/my/complaints/create">
                            <Plus className="mr-2 h-4 w-4" /> Raise complaint
                        </Link>
                    </Button>
                </div>
                <DataTable
                    columns={columns}
                    data={complaints}
                    searchKey="unit"
                    searchPlaceholder="Search by unit code…"
                />
            </div>
        </>
    );
}

StudentComplaintsIndex.layout = { breadcrumbs };
