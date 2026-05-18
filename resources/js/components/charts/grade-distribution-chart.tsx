import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

const GRADE_COLORS: Record<string, string> = {
    A: '#16a34a',
    B: '#22c55e',
    C: '#facc15',
    D: '#f97316',
    F: '#dc2626',
};

export function GradeDistributionChart({
    data,
}: {
    data: Record<string, number>;
}) {
    const rows = Object.entries(data).map(([grade, count]) => ({
        grade,
        count,
    }));
    const total = rows.reduce((sum, r) => sum + r.count, 0);

    if (total === 0) {
        return (
            <div className="flex h-64 items-center justify-center text-sm text-muted-foreground">
                No published results match the filters.
            </div>
        );
    }

    return (
        <ResponsiveContainer width="100%" height={300}>
            <BarChart
                data={rows}
                margin={{ top: 8, right: 16, left: 0, bottom: 0 }}
            >
                <CartesianGrid strokeDasharray="3 3" className="stroke-muted" />
                <XAxis dataKey="grade" />
                <YAxis allowDecimals={false} />
                <Tooltip
                    contentStyle={{ borderRadius: 6, fontSize: 12 }}
                    formatter={(value: number) => [
                        `${value} student${value === 1 ? '' : 's'}`,
                        'Count',
                    ]}
                />
                <Bar dataKey="count" radius={[4, 4, 0, 0]}>
                    {rows.map((r) => (
                        <Cell
                            key={r.grade}
                            fill={GRADE_COLORS[r.grade] ?? '#94a3b8'}
                        />
                    ))}
                </Bar>
            </BarChart>
        </ResponsiveContainer>
    );
}
