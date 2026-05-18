import { Head } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { DataTable } from '@/components/data-table';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin' },
    { title: 'Notifications', href: '/admin/notifications' },
];

type Row = {
    id: string;
    type: string;
    recipient_name: string;
    recipient_email: string;
    recipient_phone: string;
    unit_code: string | null;
    semester: string | null;
    sms_payload: string | null;
    email_subject: string | null;
    created_at: string;
    read_at: string | null;
};

export default function AdminNotifications({
    notifications,
}: {
    notifications: Row[];
}) {
    const columns: ColumnDef<Row>[] = [
        {
            id: 'recipient',
            header: 'Recipient',
            accessorFn: (r) => r.recipient_name,
            cell: ({ row }) => (
                <div>
                    <div className="font-medium">
                        {row.original.recipient_name}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {row.original.recipient_email}
                    </div>
                </div>
            ),
        },
        {
            id: 'type',
            header: 'Type',
            cell: ({ row }) => (
                <Badge variant="outline">{row.original.type}</Badge>
            ),
        },
        {
            id: 'unit',
            header: 'Unit',
            accessorFn: (r) => r.unit_code ?? '—',
        },
        {
            id: 'semester',
            header: 'Semester',
            accessorFn: (r) => r.semester ?? '—',
        },
        {
            id: 'sms',
            header: 'SMS payload',
            cell: ({ row }) =>
                row.original.sms_payload ? (
                    <span className="font-mono text-xs">
                        {row.original.sms_payload}
                    </span>
                ) : (
                    '—'
                ),
        },
        {
            id: 'sent_at',
            header: 'Sent',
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
            <Head title="Notifications" />
            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Notifications"
                    description="Outbound emails and SMS dispatched by the system. SMS payloads are logged when SMS_DRIVER=log."
                />
                <DataTable
                    columns={columns}
                    data={notifications}
                    searchKey="recipient"
                    searchPlaceholder="Search by recipient name…"
                />
            </div>
        </>
    );
}

AdminNotifications.layout = { breadcrumbs };
