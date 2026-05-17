import { Form, Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import EnrollmentController from '@/actions/App/Http/Controllers/Admin/EnrollmentController';
import { DataTable } from '@/components/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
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
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';
import type { Enrollment, Student, UnitOffering } from '@/types/domain';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin' },
    { title: 'Enrollments', href: '/admin/enrollments' },
];

type Props = {
    enrollments: Enrollment[];
    students: Student[];
    offerings: UnitOffering[];
};

export default function EnrollmentsIndex({
    enrollments,
    students,
    offerings,
}: Props) {
    const [editing, setEditing] = useState<Enrollment | null>(null);
    const [creating, setCreating] = useState(false);

    const columns: ColumnDef<Enrollment>[] = [
        {
            id: 'reg_no',
            header: 'Reg No',
            accessorFn: (r) => r.student?.reg_no ?? '—',
        },
        {
            id: 'student_name',
            header: 'Student',
            accessorFn: (r) => r.student?.user?.name ?? '—',
        },
        {
            id: 'unit',
            header: 'Unit',
            accessorFn: (r) => r.unit_offering?.unit?.code ?? '—',
        },
        {
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row }) => (
                <Badge variant="outline">{row.original.status}</Badge>
            ),
        },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <div className="flex justify-end gap-1">
                    <Button
                        variant="ghost"
                        size="icon"
                        onClick={() => setEditing(row.original)}
                    >
                        <Pencil className="size-4" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        onClick={() => {
                            if (confirm('Delete this enrollment?')) {
                                router.delete(
                                    EnrollmentController.destroy(
                                        row.original.id,
                                    ).url,
                                );
                            }
                        }}
                    >
                        <Trash2 className="size-4" />
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Enrollments" />
            <div className="space-y-6 px-4 py-6">
                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title="Enrollments"
                        description="Students enrolled in unit offerings."
                    />
                    <Button onClick={() => setCreating(true)}>
                        <Plus className="size-4" /> New enrollment
                    </Button>
                </div>
                <DataTable
                    columns={columns}
                    data={enrollments}
                    searchKey="reg_no"
                />
                <EnrollmentDialog
                    open={creating}
                    onClose={() => setCreating(false)}
                    enrollment={null}
                    students={students}
                    offerings={offerings}
                />
                <EnrollmentDialog
                    open={editing !== null}
                    onClose={() => setEditing(null)}
                    enrollment={editing}
                    students={students}
                    offerings={offerings}
                />
            </div>
        </>
    );
}

EnrollmentsIndex.layout = { breadcrumbs };

function EnrollmentDialog({
    open,
    onClose,
    enrollment,
    students,
    offerings,
}: {
    open: boolean;
    onClose: () => void;
    enrollment: Enrollment | null;
    students: Student[];
    offerings: UnitOffering[];
}) {
    const isEdit = enrollment !== null;
    const action = isEdit
        ? EnrollmentController.update.form(enrollment.id)
        : EnrollmentController.store.form();

    return (
        <Dialog open={open} onOpenChange={(o) => (o ? null : onClose())}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? 'Edit enrollment' : 'New enrollment'}
                    </DialogTitle>
                </DialogHeader>
                <Form
                    {...action}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-4"
                    onSuccess={() => onClose()}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="student_id">Student</Label>
                                <Select
                                    name="student_id"
                                    defaultValue={
                                        enrollment?.student_id?.toString() ??
                                        students[0]?.id?.toString() ??
                                        ''
                                    }
                                >
                                    <SelectTrigger id="student_id">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {students.map((s) => (
                                            <SelectItem
                                                key={s.id}
                                                value={s.id.toString()}
                                            >
                                                {s.reg_no}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.student_id} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="unit_offering_id">
                                    Unit offering
                                </Label>
                                <Select
                                    name="unit_offering_id"
                                    defaultValue={
                                        enrollment?.unit_offering_id?.toString() ??
                                        offerings[0]?.id?.toString() ??
                                        ''
                                    }
                                >
                                    <SelectTrigger id="unit_offering_id">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {offerings.map((o) => (
                                            <SelectItem
                                                key={o.id}
                                                value={o.id.toString()}
                                            >
                                                {o.unit?.code ??
                                                    `Offering #${o.id}`}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.unit_offering_id} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="status">Status</Label>
                                <Select
                                    name="status"
                                    defaultValue={
                                        enrollment?.status ?? 'active'
                                    }
                                >
                                    <SelectTrigger id="status">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {['active', 'dropped', 'completed'].map(
                                            (s) => (
                                                <SelectItem key={s} value={s}>
                                                    {s}
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.status} />
                            </div>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={onClose}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {isEdit ? 'Save' : 'Create'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
