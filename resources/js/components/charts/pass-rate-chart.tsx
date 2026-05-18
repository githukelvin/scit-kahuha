import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

export type PassRateRow = {
    unit_code: string;
    unit_name: string;
    semester: string;
    total: number;
    passed: number;
    pass_rate: number;
};

export function PassRateChart({ data }: { data: PassRateRow[] }) {
    if (data.length === 0) {
        return (
            <div className="flex h-64 items-center justify-center text-sm text-muted-foreground">
                No published results match the filters.
            </div>
        );
    }

    return (
        <ResponsiveContainer width="100%" height={300}>
            <BarChart
                data={data}
                margin={{ top: 8, right: 16, left: 0, bottom: 0 }}
            >
                <CartesianGrid strokeDasharray="3 3" className="stroke-muted" />
                <XAxis dataKey="unit_code" />
                <YAxis domain={[0, 100]} tickFormatter={(v) => `${v}%`} />
                <Tooltip content={<PassRateTooltip />} />
                <Bar
                    dataKey="pass_rate"
                    fill="hsl(var(--primary))"
                    radius={[4, 4, 0, 0]}
                />
            </BarChart>
        </ResponsiveContainer>
    );
}

function PassRateTooltip({
    active,
    payload,
}: {
    active?: boolean;
    payload?: Array<{ payload: PassRateRow }>;
}) {
    if (!active || !payload?.length) {
        return null;
    }

    const row = payload[0].payload;

    return (
        <div className="rounded-md border bg-background p-3 text-xs shadow">
            <div className="font-semibold">
                {row.unit_code} — {row.unit_name}
            </div>
            <div className="text-muted-foreground">{row.semester}</div>
            <div className="mt-1">
                Passed {row.passed} / {row.total} ({row.pass_rate}%)
            </div>
        </div>
    );
}
