import React from 'react';

import { downloadRowsAsExcel, formatNumber, formatPercentage } from '../utils/exportar.js';

const LEVEL_COLUMNS = [
    { key: 'very_satisfied_answers', label: 'Muy satisfecho' },
    { key: 'satisfied_level_answers', label: 'Satisfecho' },
    { key: 'acceptable_answers', label: 'Aceptable' },
    { key: 'dissatisfied_level_answers', label: 'Insatisfecho' },
    { key: 'very_dissatisfied_answers', label: 'Muy insatisfecho' },
];

const EXPORT_COLUMNS = [
    { key: 'name', label: 'Nombre' },
    { key: 'surveys', label: 'Encuestas' },
    { key: 'satisfaction_percentage', label: 'Indicador' },
    { key: 'satisfaction_level', label: 'Nivel' },
    { key: 'average_score', label: 'Promedio' },
    ...LEVEL_COLUMNS.map(({ key, label }) => ({ key, label })),
];

export default function TablaConsolidada({ rows, etiquetaEntidad, encuestasMinimas }) {
    const exportRows = rows.map((row) => ({
        name: row.name,
        surveys: row.surveys,
        satisfaction_percentage: `${Number(row.satisfaction_percentage ?? 0).toFixed(2)}%`,
        satisfaction_level: row.satisfaction_level ?? '',
        average_score: Number(row.average_score ?? 0).toFixed(2),
        ...Object.fromEntries(LEVEL_COLUMNS.map(({ key }) => [key, row[key] ?? 0])),
    }));

    return (
        <section className="ms-report-card">
            <div className="ms-statistics-table-header">
                <div>
                    <h2>Tabla consolidada</h2>
                    <p>Detalle por {etiquetaEntidad.toLowerCase()} con volumen, indicador ponderado, nivel y respuestas por nivel (formula de la sede principal).</p>
                </div>

                <button
                    type="button"
                    className="ms-btn ms-btn-secondary"
                    onClick={() => downloadRowsAsExcel(EXPORT_COLUMNS, exportRows, `tabla-${etiquetaEntidad}`)}
                >
                    Exportar Excel
                </button>
            </div>

            <p className="ms-form-note">
                Los rankings de calidad consideran un minimo de {formatNumber(encuestasMinimas)} encuestas completas.
            </p>

            <div className="ms-table-shell">
                <table className="ms-data-table">
                    <thead>
                        <tr>
                            <th>{etiquetaEntidad}</th>
                            <th>Encuestas</th>
                            <th>Indicador</th>
                            <th>Nivel</th>
                            <th>Promedio</th>
                            {LEVEL_COLUMNS.map(({ key, label }) => <th key={key}>{label}</th>)}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.length === 0 ? (
                            <tr>
                                <td colSpan="10">Sin registros para el periodo seleccionado.</td>
                            </tr>
                        ) : rows.map((row) => (
                            <tr key={`${row.id ?? 'null'}-${row.name}`}>
                                <td>{row.name}</td>
                                <td>{formatNumber(row.surveys)}</td>
                                <td>{formatPercentage(row.satisfaction_percentage)}</td>
                                <td>{row.satisfaction_level}</td>
                                <td>{Number(row.average_score ?? 0).toFixed(2)}</td>
                                {LEVEL_COLUMNS.map(({ key }) => <td key={key}>{formatNumber(row[key] ?? 0)}</td>)}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}
