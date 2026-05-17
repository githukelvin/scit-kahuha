import { Head, Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { ArrowRight } from 'lucide-react';
import { DataTable } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { BreadcrumbItem } from '@/types';
import type { Semester, Unit, UnitOffering } from '@/types/domain';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Teaching', href: '/teaching' },
];

type Row = UnitOffering & {
    unit: Pick<Unit, 'id' | 'code' | 'name'>;
    semester: Pick<Semester, 'id' | 'name' | 'academic_year'>;
    enrollments_count: number;
};

const statusBadge = (status: string) => {
    if (status === 'submitted') {
        return <Badge variant="secondary">Submitted</Badge>;
    }

    if (status === 'approved') {
        return <Badge>Approved</Badge>;
    }

    if (status === 'published') {
        return <Badge>Published</Badge>;
    }

    return <Badge variant="outline">Open</Badge>;
};

export default function TeachingIndex({ offerings }: { offerings: Row[] }) {
    const columns: ColumnDef<Row>[] = [
        { id: 'code', header: 'Unit code', accessorFn: (r) => r.unit.code },
        { id: 'name', header: 'Title', accessorFn: (r) => r.unit.name },
        {
            id: 'semester',
            header: 'Semester',
            accessorFn: (r) => `${r.semester.name} ${r.semester.academic_year}`,
        },
        {
            accessorKey: 'enrollments_count',
            header: 'Enrolled',
        },
        {
            id: 'status',
            header: 'Status',
            cell: ({ row }) => statusBadge(row.original.status),
        },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <div className="flex justify-end">
                    <Button asChild variant="ghost" size="sm">
                        <Link href={`/teaching/${row.original.id}/marks`}>
                            Enter marks <ArrowRight className="size-4" />
                        </Link>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="My Teaching" />
            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="My Teaching"
                    description="Unit offerings assigned to you for the current semester."
                />
                <DataTable
                    columns={columns}
                    data={offerings}
                    searchKey="name"
                />
            </div>
        </>
    );
}

TeachingIndex.layout = { breadcrumbs };
