import { Link, usePage } from '@inertiajs/react';
import {
    BarChart3,
    Bell,
    BookOpen,
    BookText,
    CalendarRange,
    ClipboardCheck,
    FolderGit2,
    GraduationCap,
    LayoutGrid,
    ListChecks,
    MessageSquare,
    Shield,
    UserCog,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem, SharedData } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const adminNavItems: NavItem[] = [
    { title: 'Admin Home', href: '/admin', icon: Shield },
    { title: 'Programmes', href: '/admin/programmes', icon: GraduationCap },
    { title: 'Semesters', href: '/admin/semesters', icon: CalendarRange },
    { title: 'Units', href: '/admin/units', icon: BookText },
    { title: 'Users', href: '/admin/users', icon: UserCog },
    { title: 'Students', href: '/admin/students', icon: Users },
    { title: 'Unit Offerings', href: '/admin/unit-offerings', icon: BookOpen },
    { title: 'Enrollments', href: '/admin/enrollments', icon: ListChecks },
    { title: 'Notifications', href: '/admin/notifications', icon: Bell },
    { title: 'Reports', href: '/reports', icon: BarChart3 },
];

const lecturerNavItems: NavItem[] = [
    { title: 'My Teaching', href: '/teaching', icon: BookOpen },
    { title: 'Complaints', href: '/teaching/complaints', icon: MessageSquare },
];

const directorNavItems: NavItem[] = [
    { title: 'Approvals', href: '/approvals', icon: ClipboardCheck },
    {
        title: 'Complaints Audit',
        href: '/approvals/complaints',
        icon: MessageSquare,
    },
    { title: 'Reports', href: '/reports', icon: BarChart3 },
];

const studentNavItems: NavItem[] = [
    { title: 'My Results', href: '/my/results', icon: GraduationCap },
    { title: 'My Complaints', href: '/my/complaints', icon: MessageSquare },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const { auth } = usePage<SharedData>().props;
    const isAdmin = auth.user?.roles?.includes('admin') ?? false;
    const isLecturer = auth.user?.roles?.includes('lecturer') ?? false;
    const isDirector = auth.user?.roles?.includes('director') ?? false;
    const isStudent = auth.user?.roles?.includes('student') ?? false;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                {isStudent && (
                    <NavMain items={studentNavItems} label="Studies" />
                )}
                {isLecturer && (
                    <NavMain items={lecturerNavItems} label="Teaching" />
                )}
                {isDirector && (
                    <NavMain items={directorNavItems} label="Approvals" />
                )}
                {isAdmin && (
                    <NavMain items={adminNavItems} label="Administration" />
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
