import { Head } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import {
    BookOpen,
    BookText,
    CalendarRange,
    GraduationCap,
    ListChecks,
    UserCog,
    Users,
} from 'lucide-react';
import Heading from '@/components/heading';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Admin', href: '/admin' }];

const tiles = [
    {
        title: 'Programmes',
        href: '/admin/programmes',
        icon: GraduationCap,
        desc: 'Academic programmes (DIT, B.Tech…)',
    },
    {
        title: 'Semesters',
        href: '/admin/semesters',
        icon: CalendarRange,
        desc: 'Academic year semesters',
    },
    {
        title: 'Units',
        href: '/admin/units',
        icon: BookText,
        desc: 'Course units per programme',
    },
    {
        title: 'Users',
        href: '/admin/users',
        icon: UserCog,
        desc: 'Staff & student accounts + roles',
    },
    {
        title: 'Students',
        href: '/admin/students',
        icon: Users,
        desc: 'Student records, reg numbers, cohorts',
    },
    {
        title: 'Unit Offerings',
        href: '/admin/unit-offerings',
        icon: BookOpen,
        desc: 'Unit × semester × lecturer',
    },
    {
        title: 'Enrollments',
        href: '/admin/enrollments',
        icon: ListChecks,
        desc: 'Students enrolled in offerings',
    },
];

export default function AdminDashboard() {
    return (
        <>
            <Head title="Admin" />
            <div className="space-y-6 px-4 py-6">
                <Heading
                    title="Administration"
                    description="Manage SCIT RMS reference data and rosters."
                />
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    {tiles.map(({ title, href, icon: Icon, desc }) => (
                        <Link key={href} href={href} prefetch>
                            <Card className="transition hover:border-foreground/30 hover:shadow-sm">
                                <CardHeader className="flex flex-row items-center gap-3 space-y-0">
                                    <Icon className="size-5 text-muted-foreground" />
                                    <CardTitle className="text-base">
                                        {title}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <CardDescription>{desc}</CardDescription>
                                </CardContent>
                            </Card>
                        </Link>
                    ))}
                </div>
            </div>
        </>
    );
}

AdminDashboard.layout = { breadcrumbs };
