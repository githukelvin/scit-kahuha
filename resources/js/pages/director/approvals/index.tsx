import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { ArrowRight, CheckCheck } from 'lucide-react';
import { DataTable } from '@/components/data-table';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Approvals', href: '/approvals' },
];

type Row = {
    id: number;
    status: string;
    updated_at: string;
    enrollments_count: number;
    unit?: { id: number; code: string; name: string };
    semester?: { id: number; name: string; academic_year: string };
    lecturer?: { id: number; name: string; email: string };
};

export default function ApprovalsIndex({ offerings }: { offerings: Row[] }) {
    const columns: ColumnDef<Row>[] = [
        {
            id: 'code',
            header: 'Unit code',
            accessorFn: (r) => r.unit?.code ?? '—',
        },
        { id: 'name', header: 'Title', accessorFn: (r) => r.unit?.name ?? '' },
        {
            id: 'semester',
            header: 'Semester',
            accessorFn: (r) =>
                `${r.semester?.name ?? ''} ${r.semester?.academic_year ?? ''}`,
        },
        {
            id: 'lecturer',
            header: 'Lecturer',
            accessorFn: (r) => r.lecturer?.name ?? '—',
        },
        { accessorKey: 'enrollments_count', header: 'Students' },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <div className="flex justify-end">
                    <Button asChild variant="ghost" size="sm">
                        <Link href={`/approvals/${row.original.id}`}>
                            Review <ArrowRight className="size-4" />
                        </Link>
                    </Button>
                </div>
            ),
        },
    ];

    function onBatchApprove() {
        if (
            confirm(
                `Approve all ${offerings.length} submitted offering(s)? Results will be computed and published immediately.`,
            )
        ) {
            router.post(
                '/approvals/batch-approve',
                {},
                { preserveScroll: true },
            );
        }
    }

    return (
        <>
            <Head title="Approvals" />
            <div className="space-y-6 px-4 py-6">
                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title="Approvals"
                        description="Mark sheets submitted by lecturers awaiting your review."
                    />
                    {offerings.length > 0 && (
                        <Button onClick={onBatchApprove}>
                            <CheckCheck className="size-4" />
                            Approve all ({offerings.length})
                        </Button>
                    )}
                </div>
                <DataTable
                    columns={columns}
                    data={offerings}
                    searchKey="name"
                />
            </div>
        </>
    );
}

ApprovalsIndex.layout = { breadcrumbs };
