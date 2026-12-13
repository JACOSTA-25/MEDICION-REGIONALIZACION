import React, { useEffect, useMemo, useState } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    LabelList,
    Pie,
    PieChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

import { CHART_COLORS, OTHERS_COLOR, formatNumber, formatPercentage } from '../utils/exportar.js';

const INK = '#03090F';
const MUTED = '#4A5560';
const GRID = '#E3EDEF';
const TRACK = '#EEF4F5';
const FONT = 'Roboto, system-ui, sans-serif';

const BAR_VARIANTS = {
    count: { fill: '#047D8B', track: false },
    satisfaction: { fill: '#047D8B', track: true },
    worst: { fill: '#CC5E50', track: true },
};

const MAX_DONUT_SLICES = 5;

function compactPercent(value) {
    const number = Number(value ?? 0);

    return `${number.toLocaleString('es-CO', { maximumFractionDigits: 1 })}%`;
}

function niceTicks(maxValue, count = 4) {
    const max = Math.max(Number(maxValue) || 0, 1);
    const rough = max / count;
    const power = 10 ** Math.floor(Math.log10(rough));
    const step = [1, 2, 2.5, 5, 10].map((factor) => factor * power).find((candidate) => candidate >= rough) ?? rough;
    const stepInt = Math.max(1, Math.ceil(step));
    const top = Math.ceil(max / stepInt) * stepInt;
    const ticks = [];

    for (let value = 0; value <= top; value += stepInt) {
        ticks.push(value);
    }

    return ticks;
}

function splitLabel(value, maxChars = 26, maxLines = 2) {
    const words = String(value ?? '').split(/\s+/).filter(Boolean);
    const lines = [];
    let current = '';

    words.forEach((word) => {
        const candidate = current ? `${current} ${word}` : word;

        if (candidate.length <= maxChars || !current) {
            current = candidate;
        } else {
            lines.push(current);
            current = word;
        }
    });

    if (current) {
        lines.push(current);
    }

    if (lines.length > maxLines) {
        const kept = lines.slice(0, maxLines);
        const last = kept[maxLines - 1];
        kept[maxLines - 1] = `${last.slice(0, Math.max(0, maxChars - 1))}…`;

        return kept;
    }

    return lines.map((line) => line.length > maxChars ? `${line.slice(0, maxChars - 1)}…` : line);
}

function useNarrowScreen(breakpoint = 640) {
    const query = `(max-width: ${breakpoint}px)`;
    const [narrow, setNarrow] = useState(() => typeof window !== 'undefined' && window.matchMedia(query).matches);

    useEffect(() => {
        const media = window.matchMedia(query);
        const update = () => setNarrow(media.matches);
        media.addEventListener('change', update);

        return () => media.removeEventListener('change', update);
    }, [query]);

    return narrow;
}

function CategoryTick({ x, y, payload, maxChars = 26 }) {
    const lines = splitLabel(payload?.value, maxChars);
    const lineHeight = 14;
    const offset = ((lines.length - 1) * lineHeight) / 2;

    return (
        <g transform={`translate(${x},${y})`}>
            <title>{payload?.value}</title>
            <text
                x={-10}
                y={-offset}
                textAnchor="end"
                fill={INK}
                fontSize={12.5}
                fontFamily={FONT}
                dominantBaseline="middle"
            >
                {lines.map((line, index) => (
                    <tspan key={index} x={-10} dy={index === 0 ? 0 : lineHeight}>{line}</tspan>
                ))}
            </text>
        </g>
    );
}

function ChartTooltip({ active, payload, percent = false, total = null }) {
    if (!active || !payload?.length) {
        return null;
    }

    const row = payload[0];
    const value = row.value;
    const share = total ? (Number(value) / total) * 100 : null;
    const swatch = row.payload?.fill || row.color || row.fill;

    return (
        <div className="ug-chart-tooltip">
            <span className="ug-chart-tooltip-name">
                {swatch && <i style={{ backgroundColor: swatch }} />}
                {row.payload.name}
            </span>
            <strong>{percent ? formatPercentage(value) : `${formatNumber(value)} encuestas`}</strong>
            {share !== null && <small>{compactPercent(share)} del total</small>}
        </div>
    );
}

export function HorizontalChart({ data, percent = false, variant = 'count' }) {
    const style = BAR_VARIANTS[variant] ?? BAR_VARIANTS.count;
    const narrow = useNarrowScreen();
    const total = useMemo(
        () => (percent ? null : data.reduce((sum, row) => sum + Number(row.value ?? 0), 0)),
        [data, percent],
    );
    const barSize = data.length > 8 ? 14 : 20;
    const countTicks = useMemo(
        () => (percent ? null : niceTicks(Math.max(...data.map((row) => Number(row.value ?? 0))))),
        [data, percent],
    );

    return (
        <ResponsiveContainer width="100%" height="100%">
            <BarChart
                data={data}
                layout="vertical"
                margin={{ top: 4, right: narrow ? 44 : 56, bottom: 4, left: 0 }}
                barCategoryGap={data.length > 8 ? 6 : 12}
            >
                <CartesianGrid horizontal={false} stroke={GRID} />
                <XAxis
                    type="number"
                    axisLine={false}
                    tickLine={false}
                    tick={{ fill: MUTED, fontSize: 11.5, fontFamily: FONT }}
                    tickFormatter={(value) => (percent ? `${value}%` : formatNumber(value))}
                    domain={percent ? [0, 100] : [0, countTicks[countTicks.length - 1]]}
                    ticks={percent ? [0, 25, 50, 75, 100] : countTicks}
                    allowDecimals={false}
                />
                <YAxis
                    dataKey="name"
                    type="category"
                    width={narrow ? 118 : 196}
                    axisLine={false}
                    tickLine={false}
                    tick={<CategoryTick maxChars={narrow ? 15 : 26} />}
                    interval={0}
                />
                <Tooltip
                    cursor={{ fill: 'rgba(4, 125, 139, 0.06)' }}
                    content={<ChartTooltip percent={percent} total={total} />}
                />
                <Bar
                    dataKey="value"
                    fill={style.fill}
                    barSize={barSize}
                    radius={[0, 4, 4, 0]}
                    background={style.track ? { fill: TRACK, radius: 4 } : undefined}
                    isAnimationActive={false}
                >
                    <LabelList
                        dataKey="value"
                        position="right"
                        offset={8}
                        fill={INK}
                        fontSize={12}
                        fontWeight={700}
                        fontFamily={FONT}
                        formatter={(value) => (percent ? compactPercent(value) : formatNumber(value))}
                    />
                </Bar>
            </BarChart>
        </ResponsiveContainer>
    );
}

function groupSlices(data) {
    const sorted = [...data].sort((a, b) => Number(b.value ?? 0) - Number(a.value ?? 0));

    if (sorted.length <= MAX_DONUT_SLICES + 1) {
        return sorted.map((row, index) => ({ ...row, fill: CHART_COLORS[index] }));
    }

    const head = sorted.slice(0, MAX_DONUT_SLICES).map((row, index) => ({ ...row, fill: CHART_COLORS[index] }));
    const rest = sorted.slice(MAX_DONUT_SLICES);
    const restValue = rest.reduce((sum, row) => sum + Number(row.value ?? 0), 0);

    return [
        ...head,
        { name: `Resto (${rest.length})`, value: restValue, fill: OTHERS_COLOR, grouped: rest },
    ];
}

export function DistributionChart({ data }) {
    const slices = useMemo(() => groupSlices(data), [data]);
    const total = useMemo(() => slices.reduce((sum, row) => sum + Number(row.value ?? 0), 0), [slices]);

    return (
        <div className="ug-donut">
            <div className="ug-donut-plot">
                <ResponsiveContainer width="100%" height="100%">
                    <PieChart>
                        <Tooltip content={<ChartTooltip total={total} />} />
                        <Pie
                            data={slices}
                            dataKey="value"
                            nameKey="name"
                            innerRadius="64%"
                            outerRadius="92%"
                            startAngle={90}
                            endAngle={-270}
                            paddingAngle={slices.length > 1 ? 1.5 : 0}
                            stroke="#FFFFFF"
                            strokeWidth={2}
                            isAnimationActive={false}
                        >
                            {slices.map((entry) => (
                                <Cell key={entry.name} fill={entry.fill} />
                            ))}
                        </Pie>
                        <text x="50%" y="47%" textAnchor="middle" dominantBaseline="middle" fill={INK} fontSize={26} fontWeight={700} fontFamily="Montserrat, sans-serif">
                            {formatNumber(total)}
                        </text>
                        <text x="50%" y="59%" textAnchor="middle" dominantBaseline="middle" fill={MUTED} fontSize={12} fontFamily={FONT}>
                            encuestas
                        </text>
                    </PieChart>
                </ResponsiveContainer>
            </div>

            <ul className="ug-donut-legend">
                {slices.map((entry) => {
                    const share = total ? (Number(entry.value) / total) * 100 : 0;

                    return (
                        <li key={entry.name} title={entry.grouped ? entry.grouped.map((row) => row.name).join(', ') : entry.name}>
                            <i style={{ backgroundColor: entry.fill }} />
                            <span className="ug-donut-name">{entry.name}</span>
                            <span className="ug-donut-value">{formatNumber(entry.value)}</span>
                            <span className="ug-donut-share">{compactPercent(share)}</span>
                            <span className="ug-donut-bar"><b style={{ width: `${share}%`, backgroundColor: entry.fill }} /></span>
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
