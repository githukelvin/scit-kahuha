import { Form, Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import StudentController from '@/actions/App/Http/Controllers/Admin/StudentController';
import { DataTable } from '@/components/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';
import type { Programme, Student } from '@/types/domain';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin' },
    { title: 'Students', href: '/admin/students' },
];

export default function StudentsIndex({
    students,
    programmes,
}: {
    students: Student[];
    programmes: Programme[];
}) {
    const [editing, setEditing] = useState<Student | null>(null);
    const [creating, setCreating] = useState(false);

    const columns: ColumnDef<Student>[] = [
        { accessorKey: 'reg_no', header: 'Reg No' },
        { id: 'name', header: 'Name', accessorFn: (r) => r.user?.name ?? '—' },
        {
            id: 'email',
            header: 'Email',
            accessorFn: (r) => r.user?.email ?? '—',
        },
        {
            id: 'programme',
            header: 'Programme',
            cell: ({ row }) => row.original.programme?.code ?? '—',
        },
        { accessorKey: 'current_semester', header: 'Sem' },
        { accessorKey: 'year_admitted', header: 'Yr Admitted' },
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
                            if (
                                confirm(
                                    `Delete student "${row.original.reg_no}" and their user account?`,
                                )
                            ) {
                                router.delete(
                                    StudentController.destroy(row.original.id)
                                        .url,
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
            <Head title="Students" />
            <div className="space-y-6 px-4 py-6">
                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title="Students"
                        description="Student records and cohort metadata."
                    />
                    <Button onClick={() => setCreating(true)}>
                        <Plus className="size-4" /> New student
                    </Button>
                </div>
                <DataTable
                    columns={columns}
                    data={students}
                    searchKey="reg_no"
                />
                <StudentDialog
                    open={creating}
                    onClose={() => setCreating(false)}
                    student={null}
                    programmes={programmes}
                />
                <StudentDialog
                    open={editing !== null}
                    onClose={() => setEditing(null)}
                    student={editing}
                    programmes={programmes}
                />
            </div>
        </>
    );
}

StudentsIndex.layout = { breadcrumbs };

function StudentDialog({
    open,
    onClose,
    student,
    programmes,
}: {
    open: boolean;
    onClose: () => void;
    student: Student | null;
    programmes: Programme[];
}) {
    const isEdit = student !== null;
    const action = isEdit
        ? StudentController.update.form(student.id)
        : StudentController.store.form();

    return (
        <Dialog open={open} onOpenChange={(o) => (o ? null : onClose())}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? `Edit ${student.reg_no}` : 'New student'}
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
                            {!isEdit && (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">Name</Label>
                                        <Input id="name" name="name" required />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="email">Email</Label>
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            required
                                        />
                                        <InputError message={errors.email} />
                                    </div>
                                </>
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="reg_no">Registration No</Label>
                                <Input
                                    id="reg_no"
                                    name="reg_no"
                                    required
                                    defaultValue={student?.reg_no ?? ''}
                                    placeholder="SCIE/00000P/2024"
                                />
                                <InputError message={errors.reg_no} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="programme_id">Programme</Label>
                                <Select
                                    name="programme_id"
                                    defaultValue={
                                        student?.programme_id?.toString() ??
                                        programmes[0]?.id?.toString() ??
                                        ''
                                    }
                                >
                                    <SelectTrigger id="programme_id">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {programmes.map((p) => (
                                            <SelectItem
                                                key={p.id}
                                                value={p.id.toString()}
                                            >
                                                {p.code} — {p.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.programme_id} />
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="current_semester">
                                        Current semester
                                    </Label>
                                    <Input
                                        id="current_semester"
                                        name="current_semester"
                                        type="number"
                                        min={1}
                                        max={12}
                                        required
                                        defaultValue={
                                            student?.current_semester ?? 1
                                        }
                                    />
                                    <InputError
                                        message={errors.current_semester}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="year_admitted">
                                        Year admitted
                                    </Label>
                                    <Input
                                        id="year_admitted"
                                        name="year_admitted"
                                        type="number"
                                        min={2000}
                                        max={2100}
                                        required
                                        defaultValue={
                                            student?.year_admitted ??
                                            new Date().getFullYear()
                                        }
                                    />
                                    <InputError
                                        message={errors.year_admitted}
                                    />
                                </div>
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
